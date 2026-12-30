<?php
namespace Tests\Feature;
use App\Models\{BalanceTransaction,Booking,BookingDetail};
use App\Services\BookingService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;
/** Real processes with separate MySQL connections; data is committed, not wrapped in a transaction. */
class ConcurrencyTest extends TestCase {
    use DatabaseMigrations;
    protected function setUp():void {
        parent::setUp();
        if(!function_exists('pcntl_fork'))$this->markTestSkipped('Butuh ekstensi pcntl.');
    }
    /** Starts every job at the same moment in its own process. */
    private function start(array $jobs):array {
        DB::disconnect();$at=microtime(true)+0.3;$running=[];
        foreach($jobs as $job) {
            $file=tempnam(sys_get_temp_dir(),'lokik');$pid=pcntl_fork();
            if($pid===0) {
                usleep(max(0,(int)(($at-microtime(true))*1e6)));
                try {$job();$result='ok';}
                catch(\Illuminate\Validation\ValidationException $e) {$result='ditolak';}
                catch(\Throwable $e) {$result=get_class($e).': '.$e->getMessage();}
                file_put_contents($file,$result);posix_kill(getmypid(),SIGKILL);
            }
            $running[$pid]=$file;
        }
        return $running;
    }
    private function results(array $running):array {
        $out=[];foreach($running as $pid=>$file) {pcntl_waitpid($pid,$status);$out[]=file_get_contents($file);unlink($file);}
        sort($out);return $out;
    }
    public function test_only_one_customer_gets_a_contested_seat():void {
        $s=$this->showtime();$seats=$this->seatIds($s,2);$jobs=[];
        foreach(range(1,6) as $i) {$u=$this->user();$jobs[]=fn()=>app(BookingService::class)->reserve($u,$s,$seats);}
        $this->assertSame(['ditolak','ditolak','ditolak','ditolak','ditolak','ok'],$this->results($this->start($jobs)));
        $this->assertSame(1,Booking::count());$this->assertSame(2,BookingDetail::count());
    }
    public function test_simultaneous_payments_charge_once():void {
        $u=$this->user();$b=app(BookingService::class)->reserve($u,$s=$this->showtime(),$this->seatIds($s));
        $jobs=array_map(fn()=>fn()=>app(BookingService::class)->pay($u,$b,(string)Str::uuid()),range(1,5));
        $this->assertSame(array_fill(0,5,'ok'),$this->results($this->start($jobs)));
        $this->assertSame(450000,$u->fresh()->saldo);$this->assertSame(1,BalanceTransaction::where('jenis','PAYMENT')->count());
    }
    public function test_simultaneous_cancellations_refund_once():void {
        $u=$this->user();$svc=app(BookingService::class);$b=$svc->reserve($u,$s=$this->showtime(),$this->seatIds($s));$svc->pay($u,$b,(string)Str::uuid());
        $jobs=array_map(fn()=>fn()=>app(BookingService::class)->cancel($u,$b),range(1,5));
        $this->assertSame(['ditolak','ditolak','ditolak','ditolak','ok'],$this->results($this->start($jobs)));
        $this->assertSame(500000,$u->fresh()->saldo);$this->assertSame(1,BalanceTransaction::where('jenis','REFUND')->count());
    }
    public function test_a_ticket_scanned_at_several_doors_admits_once():void {
        $u=$this->user();$svc=app(BookingService::class);$b=$svc->reserve($u,$s=$this->showtime(null,null,now()->addMinutes(30)),$this->seatIds($s));$svc->pay($u,$b,(string)Str::uuid());
        $staff=$this->user('PETUGAS',0);$jobs=array_map(fn()=>fn()=>app(BookingService::class)->checkIn($staff,$b),range(1,5));
        $this->assertSame(['ditolak','ditolak','ditolak','ditolak','ok'],$this->results($this->start($jobs)));
        $this->assertNotNull($b->fresh()->dipakai_at);
    }
    /** Either the ticket is used and keeps its price, or it is refunded and stays outside. Never both. */
    public function test_scan_and_cancellation_at_the_same_moment():void {
        $svc=app(BookingService::class);$staff=$this->user('PETUGAS',0);
        foreach(range(1,3) as $i) {
            $u=$this->user();$b=$svc->reserve($u,$s=$this->showtime(null,null,now()->addMinutes(60)),$this->seatIds($s));$svc->pay($u,$b,(string)Str::uuid());
            $s->update(['mulai_at'=>now()->addMinutes(60)->addSeconds(1)]);usleep(400000);
            $this->results($this->start([fn()=>app(BookingService::class)->checkIn($staff,$b),fn()=>app(BookingService::class)->cancel($u,$b)]));
            $b->refresh();$this->assertFalse($b->dipakai_at!==null&&$b->status==='CANCELLED');
            $this->assertSame($b->status==='CANCELLED'?500000:450000,$u->fresh()->saldo);
        }
    }
    public function test_a_seat_cannot_be_sold_while_admin_marks_it_broken():void {
        foreach(range(1,4) as $i) {
            $u=$this->user();$s=$this->showtime();$seats=$this->seatIds($s);
            $close=function()use($s,$seats){$r=\Illuminate\Http\Request::create('/','PUT',['rusak'=>$seats]);$r->setLaravelSession(app('session.store'));app()->instance('request',$r);
                app(\App\Http\Controllers\AdminOperationsController::class)->seatsUpdate($r,$s->studio);};
            $r=$this->results($this->start([fn()=>app(BookingService::class)->reserve($u,$s,$seats),$close]));
            $this->assertSame(['ditolak','ok'],$r);
            $this->assertSame(\App\Models\Seat::find($seats[0])->is_active,Booking::where('jadwal_id',$s->id)->exists());
        }
    }
    /** A payment that commits while another customer claims the seat must never become EXPIRED. */
    public function test_last_second_payment_is_not_overwritten_as_expired():void {
        $svc=app(BookingService::class);$b=$svc->reserve($this->user(),$s=$this->showtime(),$this->seatIds($s));
        $b->update(['expires_at'=>now()->subSecond()]);$rival=$this->user();$seats=$this->seatIds($s);
        $running=$this->start([fn()=>app(BookingService::class)->reserve($rival,$s,$seats)]);
        DB::beginTransaction();
        Booking::whereKey($b->id)->lockForUpdate()->first()->update(['status'=>'PAID','paid_at'=>now()]);
        usleep(1300000);DB::commit();
        $this->assertSame(['ditolak'],$this->results($running));
        $this->assertSame('PAID',$b->fresh()->status);
        $this->assertSame(1,$b->details()->whereNull('released_at')->count());
    }
    public function test_one_account_cannot_open_two_holds_at_once():void {
        $u=$this->user();$jobs=[];
        foreach(range(1,5) as $i) {$s=$this->showtime();$seats=$this->seatIds($s);$jobs[]=fn()=>app(BookingService::class)->reserve($u,$s,$seats);}
        $this->assertSame(['ditolak','ditolak','ditolak','ditolak','ok'],$this->results($this->start($jobs)));
        $this->assertSame(1,Booking::count());
    }
    /** Buying, paying, cancelling and releasing while the admin shuts the schedule down must balance out. */
    public function test_shutting_down_a_schedule_while_customers_are_active():void {
        $svc=app(BookingService::class);
        foreach(range(1,3) as $round) {
            $s=$this->showtime();$seats=$this->seatIds($s,8);$users=array_map(fn()=>$this->user(),range(1,8));$b=[];
            foreach(range(0,5) as $i) {$b[$i]=$svc->reserve($users[$i],$s,[$seats[$i]]);if($i<2)$svc->pay($users[$i],$b[$i],(string)Str::uuid());}
            $jobs=[fn()=>app(BookingService::class)->deactivateShowtime($s,true)];
            foreach([0,1] as $i)$jobs[]=fn()=>app(BookingService::class)->cancel($users[$i],$b[$i]);
            foreach([2,3] as $i)$jobs[]=fn()=>app(BookingService::class)->pay($users[$i],$b[$i],(string)Str::uuid());
            foreach([4,5] as $i)$jobs[]=fn()=>app(BookingService::class)->release($users[$i],$b[$i]);
            foreach([6,7] as $i)$jobs[]=fn()=>app(BookingService::class)->reserve($users[$i],$s,[$seats[$i]]);
            $this->assertSame([],array_diff($this->results($this->start($jobs)),['ok','ditolak']));
            $this->assertFalse($s->fresh()->is_active);
            $this->assertSame(0,BookingDetail::where('jadwal_id',$s->id)->whereNull('released_at')->count());
            $this->assertSame(0,Booking::where('jadwal_id',$s->id)->where('status','!=','CANCELLED')->count());
            foreach($users as $u)$this->assertSame(500000,$u->fresh()->saldo);
        }
    }
}
