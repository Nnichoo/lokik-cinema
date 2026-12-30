<?php
namespace Tests\Feature;
use App\Models\{Booking,Film,Seat,Showtime,User};
use App\Services\ScheduleFiller;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
class AdminToolsTest extends TestCase {
    use RefreshDatabase;
    private function filmForm(array $extra=[]):array {return $extra+['judul'=>'Film Unggah','genre'=>'Drama','durasi_menit'=>100,'rating'=>'13+','sinopsis'=>'Uji unggah poster.'];}
    public function test_poster_upload_replace_and_delete():void {
        Storage::fake('public');$this->actingAs($this->user('ADMIN'));
        $this->post(route('admin.films.store'),$this->filmForm(['poster'=>UploadedFile::fake()->image('a.jpg',400,600)]))->assertSessionHasNoErrors();
        $f=Film::where('judul','Film Unggah')->firstOrFail();$old=$f->poster_path;Storage::disk('public')->assertExists($old);
        $this->get('/')->assertSee('storage/'.$old,false);
        $this->put(route('admin.films.update',$f),$this->filmForm(['poster'=>UploadedFile::fake()->image('b.png',400,600)]))->assertSessionHasNoErrors();
        $new=$f->fresh()->poster_path;$this->assertNotSame($old,$new);Storage::disk('public')->assertMissing($old);Storage::disk('public')->assertExists($new);
        $this->put(route('admin.films.update',$f),$this->filmForm(['hapus_poster'=>1]))->assertSessionHasNoErrors();
        $this->assertNull($f->fresh()->poster_path);Storage::disk('public')->assertMissing($new);
    }
    public function test_dangerous_or_unsuitable_uploads_are_rejected():void {
        Storage::fake('public');$this->actingAs($this->user('ADMIN'));
        foreach([UploadedFile::fake()->createWithContent('poster.php','<?php echo 1;'),UploadedFile::fake()->createWithContent('poster.jpg','<?php echo 1;'),
            UploadedFile::fake()->createWithContent('poster.svg','<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>'),UploadedFile::fake()->image('kecil.jpg',50,50),UploadedFile::fake()->image('besar.jpg',400,600)->size(3000)] as $file)
            $this->post(route('admin.films.store'),$this->filmForm(['poster'=>$file]))->assertSessionHasErrors('poster');
        $this->assertSame([],Storage::disk('public')->allFiles());$this->assertSame(0,Film::count());
    }
    public function test_report_counts_paid_orders_and_excludes_refunds():void {
        $u=$this->user();$film=$this->film();$studio=$this->studio('REGULAR',8);
        $s=$this->showtime($film,$studio,now()->addHours(3));$this->pay($u,$this->reserve($u,$s,2));
        $x=$this->showtime();$gone=$this->reserve($u,$x);$this->pay($u,$gone);$this->actingAs($u)->post(route('bookings.cancel',$gone))->assertSessionHasNoErrors();
        $this->reserve($u,$this->showtime());$day=today()->toDateString();$this->travelTo($s->mulai_at->copy()->addMinutes(5));
        $r=$this->actingAs($this->user('ADMIN'))->get(route('admin.report',['dari'=>$day,'sampai'=>today()->toDateString()]))->assertOk();
        $r->assertViewHas('total',100000)->assertViewHas('pesanan',1)->assertViewHas('tiket',2)->assertViewHas('refund',50000);
        $this->assertSame($film->judul,$r->viewData('film')[0]->judul);
        $row=$r->viewData('studio')->firstWhere('nama',$studio->nama.$studio->typeSuffix());$this->assertSame([2,8],[$row['terjual'],$row['kursi']]);$this->assertEquals(25,$row['persen']);
        $this->assertSame($r->viewData('total'),$r->viewData('harian')->sum('total'));
    }
    public function test_report_csv_matches_and_neutralises_formulas():void {
        $u=$this->user();$film=$this->film();$film->update(['judul'=>'=SUM(A1)']);$b=$this->reserve($u,$this->showtime($film),2);$this->pay($u,$b);
        $csv=$this->actingAs($this->user('ADMIN'))->get(route('admin.report',['format'=>'csv']))->assertOk()->streamedContent();
        $this->assertStringContainsString($b->kode_booking,$csv);$this->assertStringContainsString("'=SUM(A1)",$csv);$this->assertStringContainsString(',2,100000',$csv);
        $this->assertCount(2,array_filter(explode("\n",$csv)));
    }
    public function test_report_survives_odd_dates():void {
        $this->actingAs($this->user('ADMIN'));
        foreach(['dari=2026-02-31','dari[]=x','dari=2099-01-01&sampai=2001-01-01','dari=1990-01-01','sampai=abc'] as $q) {
            $r=$this->get('/admin/laporan?'.$q)->assertOk();$this->assertLessThanOrEqual(92,$r->viewData('harian')->count());
        }
    }
    public function test_orders_can_be_found_by_code_name_or_email():void {
        $a=$this->user();$a->update(['nama'=>'Sari Melati']);$b=$this->user();$b->update(['nama'=>'Joko 100%']);
        $one=$this->reserve($a,$this->showtime());$two=$this->reserve($b,$this->showtime());$this->pay($b,$two);$this->actingAs($this->user('ADMIN'));
        $find=fn($q)=>$this->get(route('admin.orders',$q))->assertOk()->viewData('pesanan')->pluck('id')->all();
        $this->assertSame([$one->id],$find(['cari'=>substr($one->kode_booking,4,8)]));$this->assertSame([$one->id],$find(['cari'=>'melati']));
        $this->assertSame([$two->id],$find(['cari'=>$b->email]));$this->assertSame([$two->id],$find(['cari'=>'%']));
        $this->assertSame([$two->id],$find(['status'=>'PAID']));$this->assertSame([$one->id],$find(['status'=>'PENDING']));
        $this->travel(11)->minutes();$this->assertSame([$one->id],$find(['status'=>'EXPIRED']));$this->assertSame([],$find(['status'=>'PENDING']));
        $this->get('/admin/pesanan?cari[]=x&status[]=y')->assertOk();
    }
    public function test_orders_page_reaches_beyond_the_first_twenty():void {
        $s=$this->showtime(null,$this->studio('REGULAR',25));$seats=$this->seatIds($s,25);
        foreach($seats as $id)$this->actingAs($this->user())->post(route('bookings.store',$s),['kursi'=>[$id]])->assertSessionHasNoErrors();
        $r=$this->actingAs($this->user('ADMIN'))->get(route('admin.orders',['page'=>2]))->assertOk();
        $this->assertSame(25,$r->viewData('pesanan')->total());$this->assertCount(5,$r->viewData('pesanan'));
    }
    public function test_broken_seat_is_not_sold_and_can_be_reopened():void {
        $s=$this->showtime();[$x,$y]=$this->seatIds($s,2);$admin=$this->user('ADMIN');$u=$this->user();$url=route('admin.studios.seats.update',$s->studio);
        $this->actingAs($admin)->get(route('admin.studios.seats',$s->studio))->assertOk();
        $this->put($url,['rusak'=>[$x]])->assertSessionHasNoErrors();$this->assertFalse(Seat::find($x)->is_active);
        $this->actingAs($u)->post(route('bookings.store',$s),['kursi'=>[$x]])->assertSessionHasErrors();
        $this->get(route('seats.show',$s))->assertOk();
        $this->actingAs($admin)->put($url,[])->assertSessionHasNoErrors();$this->assertTrue(Seat::find($x)->is_active);
        $this->actingAs($u)->post(route('bookings.store',$s),['kursi'=>[$x]])->assertSessionHasNoErrors();
        $this->actingAs($admin)->put($url,['rusak'=>[$x,$y]])->assertSessionHasErrors('rusak');
        $this->assertTrue(Seat::find($x)->is_active);$this->assertTrue(Seat::find($y)->is_active);
    }
    public function test_seat_form_ignores_seats_of_another_studio():void {
        $s=$this->showtime();$other=$this->seatIds($this->showtime());
        $this->actingAs($this->user('ADMIN'))->put(route('admin.studios.seats.update',$s->studio),['rusak'=>$other])->assertSessionHasNoErrors();
        $this->assertTrue(Seat::find($other[0])->is_active);
    }
    public function test_schedule_filler_never_overlaps_and_leaves_cleared_days_alone():void {
        $this->travelTo(today()->setTime(8,0));foreach(range(1,4) as $i)$this->film(90+$i*10);$a=$this->studio();$this->studio();$this->actingAs($this->user('ADMIN'));
        $this->post(route('admin.schedules.fill'))->assertSessionHasNoErrors();$n=Showtime::count();$this->assertGreaterThan(50,$n);
        foreach(Showtime::orderBy('mulai_at')->get()->groupBy('studio_id') as $rows)foreach($rows->values() as $i=>$s)if($i)$this->assertTrue($rows->values()[$i-1]->selesai_at->lte($s->mulai_at));
        $this->post(route('admin.schedules.fill'));$this->assertSame($n,Showtime::count());
        Showtime::where('studio_id',$a->id)->whereDate('mulai_at',today()->addDays(2))->update(['is_active'=>false]);
        $this->assertSame(0,app(ScheduleFiller::class)->fill(7));
    }
    public function test_filler_works_around_an_existing_show():void {
        $this->travelTo(today()->setTime(8,0));$f=$this->film(120);$st=$this->studio();$own=$this->showtime($f,$st,today()->setTime(14,0));
        app(ScheduleFiller::class)->fill(1);
        $this->assertSame(0,Showtime::where('studio_id',$st->id)->whereKeyNot($own->id)->where('mulai_at','<',$own->selesai_at)->where('selesai_at','>',$own->mulai_at)->count());
        $this->assertGreaterThan(2,Showtime::count());
    }
    public function test_admin_creates_and_removes_staff_only():void {
        $admin=$this->user('ADMIN');$this->actingAs($admin);
        $this->post(route('admin.staff.store'),['nama'=>'Petugas A','email'=>'Pintu@contoh.test','password'=>'sandi-pintu','role'=>'ADMIN','saldo'=>1000])->assertSessionHasNoErrors();
        $p=User::where('email','pintu@contoh.test')->firstOrFail();$this->assertSame(['PETUGAS',0],[$p->role,$p->saldo]);
        $this->get(route('admin.staff'))->assertOk()->assertSee('Petugas A');
        $u=$this->user();$this->delete(route('admin.staff.destroy',$u))->assertNotFound();$this->delete(route('admin.staff.destroy',$admin))->assertNotFound();
        $s=$this->showtime(null,null,now()->addMinutes(30));$b=$this->reserve($u,$s);$this->pay($u,$b);
        $this->actingAs($p)->post(route('checkin.store'),['kode'=>$b->kode_booking])->assertSessionHasNoErrors();
        $this->actingAs($admin)->delete(route('admin.staff.destroy',$p))->assertSessionHasNoErrors();
        $this->assertNull(User::find($p->id));$this->assertNotNull($b->fresh()->dipakai_at);
    }
    public function test_new_admin_pages_are_closed_to_customers():void {
        $s=$this->showtime();$this->actingAs($this->user());
        foreach([route('admin.report'),route('admin.orders'),route('admin.staff'),route('admin.studios.seats',$s->studio)] as $url)$this->get($url)->assertForbidden();
        $this->post(route('admin.schedules.fill'))->assertForbidden();$this->put(route('admin.studios.seats.update',$s->studio))->assertForbidden();
        $this->post(route('admin.staff.store'))->assertForbidden();
    }
}
