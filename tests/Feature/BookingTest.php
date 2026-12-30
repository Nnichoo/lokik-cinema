<?php
namespace Tests\Feature;
use App\Models\{BalanceTransaction,Booking};
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
class BookingTest extends TestCase {
    use RefreshDatabase;
    public static function multipliers():array {return [['REGULAR',100000],['PREMIERE',150000],['IMAX',200000]];}
    #[DataProvider('multipliers')]
    public function test_total_follows_studio_multiplier(string $tipe,int $total):void {
        $b=$this->reserve($this->user(),$this->showtime(null,$this->studio($tipe)),2);
        $this->assertSame($total,(int)$b->total);
    }
    public function test_seat_count_must_be_one_to_six():void {
        $s=$this->showtime();$u=$this->user();
        $this->actingAs($u)->post(route('bookings.store',$s),['kursi'=>$this->seatIds($s,7)])->assertSessionHasErrors('kursi');
        $this->actingAs($u)->post(route('bookings.store',$s),['kursi'=>[]])->assertSessionHasErrors('kursi');
        $this->assertSame(6,$this->reserve($u,$s,6)->details()->count());
    }
    public function test_invalid_seats_and_showtimes_are_rejected():void {
        $s=$this->showtime();$other=$this->showtime();$u=$this->user();
        $this->actingAs($u)->post(route('bookings.store',$s),['kursi'=>$this->seatIds($other)])->assertSessionHasErrors('booking');
        foreach([$this->showtime(null,null,now()->subMinute()),$this->showtime(null,null,null,false)] as $closed)
            $this->actingAs($u)->post(route('bookings.store',$closed),['kursi'=>$this->seatIds($closed)])->assertSessionHasErrors('booking');
        $this->assertSame(0,Booking::count());
    }
    public function test_held_seat_is_unavailable_until_ten_minutes_pass():void {
        $this->freezeSecond();
        $s=$this->showtime();$first=$this->reserve($this->user(),$s);$second=$this->user();
        $this->travel(599)->seconds();
        $this->actingAs($second)->post(route('bookings.store',$s),['kursi'=>$this->seatIds($s)])->assertSessionHasErrors('booking');
        $this->travel(1)->seconds();
        $this->reserve($second,$s);
        $this->assertSame('EXPIRED',$first->fresh()->status);
    }
    public function test_expire_command_releases_only_overdue_holds():void {
        $this->freezeSecond();
        $old=$this->reserve($this->user(),$this->showtime());
        $this->travel(5)->minutes();$new=$this->reserve($this->user(),$this->showtime());
        $this->travel(5)->minutes();$this->assertSame(0,$this->artisan('lokik:expire'));
        $this->assertSame('EXPIRED',$old->fresh()->status);
        $this->assertSame(0,$old->details()->whereNull('released_at')->count());
        $this->assertSame('PENDING',$new->fresh()->status);
    }
    public function test_payment_is_charged_once():void {
        $u=$this->user();$b=$this->reserve($u,$this->showtime(),2);
        $this->pay($u,$b)->assertSessionHasNoErrors();$this->pay($u,$b)->assertSessionHasNoErrors();
        $this->assertSame(400000,$u->fresh()->saldo);$this->assertSame('PAID',$b->fresh()->status);
        $this->assertSame(1,BalanceTransaction::where('jenis','PAYMENT')->count());
    }
    public function test_insufficient_balance_changes_nothing():void {
        $u=$this->user(saldo:49999);$b=$this->reserve($u,$this->showtime());
        $this->pay($u,$b)->assertSessionHasErrors('booking');
        $this->assertSame(49999,$u->fresh()->saldo);$this->assertSame('PENDING',$b->fresh()->status);
        $this->assertSame(0,BalanceTransaction::count());
    }
    public function test_late_payment_is_rejected_and_expired_status_is_saved():void {
        $u=$this->user();$b=$this->reserve($u,$this->showtime());
        $this->travel(11)->minutes();
        $this->pay($u,$b)->assertSessionHasErrors('booking');
        $this->assertSame(500000,$u->fresh()->saldo);$this->assertSame('EXPIRED',$b->fresh()->status);
        $this->assertSame(0,$b->details()->whereNull('released_at')->count());
    }
    public function test_refund_allowed_at_exactly_sixty_minutes_and_only_once():void {
        $this->freezeSecond();
        $u=$this->user();$s=$this->showtime();$b=$this->reserve($u,$s);$this->pay($u,$b);
        $this->travelTo($s->mulai_at->copy()->subMinutes(60));
        $this->actingAs($u)->post(route('bookings.cancel',$b))->assertSessionHasNoErrors();
        $this->actingAs($u)->post(route('bookings.cancel',$b))->assertSessionHasErrors('booking');
        $this->assertSame(500000,$u->fresh()->saldo);$this->assertSame('CANCELLED',$b->fresh()->status);
        $this->assertSame(1,BalanceTransaction::where('jenis','REFUND')->count());
        $this->reserve($this->user(),$s);
    }
    public function test_refund_rejected_after_cutoff():void {
        $this->freezeSecond();
        $u=$this->user();$s=$this->showtime();$b=$this->reserve($u,$s);$this->pay($u,$b);
        $this->travelTo($s->mulai_at->copy()->subMinutes(60)->addSecond());
        $this->actingAs($u)->post(route('bookings.cancel',$b))->assertSessionHasErrors('booking');
        $this->assertSame(450000,$u->fresh()->saldo);$this->assertSame('PAID',$b->fresh()->status);
    }
}
