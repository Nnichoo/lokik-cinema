<?php
namespace Tests\Feature;
use App\Models\{BalanceTransaction,Booking,Film,Seat,Showtime,Studio,User};
use Illuminate\Database\{QueryException,UniqueConstraintViolationException};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB,Route};
use Illuminate\Support\Str;
use Tests\TestCase;
/** Rules from Business Rules V2.0 that no other suite checks directly, and the evidence table itself. */
class BusinessRulesTest extends TestCase {
    use RefreshDatabase;
    public function test_registration_needs_name_email_and_password():void {
        $ok=['nama'=>'Baru','email'=>'baru@contoh.test','password'=>'rahasia-uji','password_confirmation'=>'rahasia-uji'];
        foreach(['nama','email','password'] as $field)$this->post(route('register.store'),[$field=>'']+$ok)->assertSessionHasErrors($field);
        $this->post(route('register.store'),['email'=>'bukan-email']+$ok)->assertSessionHasErrors('email');
        $this->assertSame(0,User::count());
    }
    public function test_guest_must_log_in_to_order_top_up_or_see_history():void {
        $s=$this->showtime();
        $this->post(route('bookings.store',$s),['kursi'=>$this->seatIds($s)])->assertRedirect(route('login'));
        $this->post(route('wallet.topup'),['nominal'=>50000,'request_key'=>(string)Str::uuid()])->assertRedirect(route('login'));
        foreach(['bookings.index','wallet.index','account.edit','admin.dashboard','checkin.index'] as $r)$this->get(route($r))->assertRedirect(route('login'));
        $this->assertSame(0,Booking::count());
    }
    public function test_top_up_stays_between_fifty_and_five_hundred_thousand():void {
        $u=$this->user(saldo:0);$send=fn($n)=>$this->actingAs($u)->post(route('wallet.topup'),['nominal'=>$n,'request_key'=>(string)Str::uuid()]);
        foreach([49999,500001,0,-50000,'abc'] as $n)$send($n)->assertSessionHasErrors('nominal');
        $this->assertSame(0,$u->fresh()->saldo);
        $send(50000)->assertSessionHasNoErrors();$send(500000)->assertSessionHasNoErrors();$this->assertSame(550000,$u->fresh()->saldo);
    }
    public function test_database_itself_refuses_a_negative_balance():void {
        $u=$this->user(saldo:10);$this->expectException(QueryException::class);
        DB::table('users')->where('id',$u->id)->update(['saldo'=>-1]);
    }
    public function test_every_balance_change_is_in_the_ledger_and_adds_up():void {
        $this->post(route('register.store'),['nama'=>'Baru','email'=>'baru@contoh.test','password'=>'rahasia-uji','password_confirmation'=>'rahasia-uji']);
        $u=User::sole();$this->actingAs($u)->post(route('wallet.topup'),['nominal'=>100000,'request_key'=>(string)Str::uuid()]);
        $b=$this->reserve($u,$this->showtime(),2);$this->pay($u,$b);$this->actingAs($u)->post(route('bookings.cancel',$b));
        $rows=BalanceTransaction::where('user_id',$u->id)->orderBy('id')->get();
        $this->assertSame([['TOPUP',500000],['TOPUP',600000],['PAYMENT',500000],['REFUND',600000]],$rows->map(fn($t)=>[$t->jenis,(int)$t->saldo_setelah])->all());
        $this->assertSame(600000,$u->fresh()->saldo);
        $this->actingAs($u)->get(route('wallet.index'))->assertOk()->assertSee('simulasi');
    }
    public function test_film_page_shows_details_and_all_its_schedules():void {
        $f=$this->film(97);$a=$this->showtime($f);$b=$this->showtime($f,null,now()->addDays(2));
        $r=$this->get(route('films.show',$f))->assertOk();
        foreach([$f->judul,$f->genre,'97',$f->rating,$f->sinopsis] as $text)$r->assertSee($text);
        $r->assertSee(route('seats.show',$a))->assertSee(route('seats.show',$b));
    }
    public function test_schedule_needs_film_studio_time_and_price():void {
        $this->actingAs($this->user('ADMIN'))->post(route('admin.schedules.store'),[])->assertSessionHasErrors(['film_id','studio_id','mulai_at','harga_dasar']);
        $this->assertSame(0,Showtime::count());
    }
    public function test_studio_grid_becomes_the_seat_map():void {
        $this->actingAs($this->user('ADMIN'))->post(route('admin.studios.store'),['bioskop'=>'Uji','nama'=>'Studio Grid','tipe'=>'REGULAR','baris'=>3,'kolom'=>4])->assertSessionHasNoErrors();
        $studio=Studio::sole();$this->assertSame(['A1','A2','A3','A4','B1','B2','B3','B4','C1','C2','C3','C4'],Seat::where('studio_id',$studio->id)->orderBy('id')->pluck('kode')->all());
        $r=$this->get(route('seats.show',$this->showtime(null,$studio)))->assertOk();
        foreach(['Baris A','Baris B','Baris C','Kursi C4'] as $text)$r->assertSee($text);
    }
    public function test_paid_seat_cannot_be_sold_again():void {
        $s=$this->showtime();$u=$this->user();$this->pay($u,$this->reserve($u,$s));$this->travel(30)->minutes();
        $this->actingAs($this->user())->post(route('bookings.store',$s),['kursi'=>$this->seatIds($s)])->assertSessionHasErrors('booking');
        $row=(array)DB::table('detail_pemesanan')->first(['pemesanan_id','jadwal_id','kursi_id','harga_satuan']);
        $other=$this->reserve($this->user(),$this->showtime());
        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('detail_pemesanan')->insert(['pemesanan_id'=>$other->id]+$row);
    }
    public function test_total_is_shown_before_paying():void {
        $u=$this->user();$b=$this->reserve($u,$this->showtime(null,$this->studio('IMAX')),2);
        $this->actingAs($u)->get(route('bookings.show',$b))->assertOk()->assertSee('Rp200.000')->assertSee(route('bookings.pay',$b));
        $this->assertSame(500000,$u->fresh()->saldo);
    }
    public function test_payment_failure_halfway_changes_nothing():void {
        $u=$this->user();$b=$this->reserve($u,$this->showtime(),2);
        BalanceTransaction::creating(fn()=>throw new \RuntimeException('listrik padam'));
        $this->pay($u,$b)->assertStatus(500);
        $this->assertSame(500000,$u->fresh()->saldo);$this->assertSame('PENDING',$b->fresh()->status);$this->assertNull($b->fresh()->paid_at);$this->assertSame(0,BalanceTransaction::count());
    }
    public function test_booking_codes_are_unique_in_the_database():void {
        $a=$this->reserve($this->user(),$this->showtime());$b=$this->reserve($this->user(),$this->showtime());
        $this->assertMatchesRegularExpression('/^LKK-[A-Z0-9]{12}$/',$a->kode_booking);$this->assertNotSame($a->kode_booking,$b->kode_booking);
        $this->expectException(UniqueConstraintViolationException::class);$b->update(['kode_booking'=>$a->kode_booking]);
    }
    public function test_paid_ticket_can_be_viewed_and_printed():void {
        $u=$this->user();$b=$this->reserve($u,$this->showtime(),2);$this->pay($u,$b);
        $this->actingAs($u)->get(route('bookings.show',$b))->assertOk()->assertSee($b->kode_booking)->assertSee('A1, A2')->assertSee('Cetak tiket');
    }
    public function test_cancelled_order_stays_in_history():void {
        $u=$this->user();$b=$this->reserve($u,$this->showtime());$this->pay($u,$b);$this->actingAs($u)->post(route('bookings.cancel',$b));
        $this->assertSame('CANCELLED',$b->fresh()->status);$this->assertNotNull($b->fresh()->cancelled_at);
        $this->actingAs($u)->get(route('bookings.index',['lihat'=>'lalu']))->assertSee($b->showtime->film->judul)->assertSee('Dibatalkan');
    }
    public function test_admin_can_add_and_edit_films_and_schedules():void {
        $this->actingAs($this->user('ADMIN'));$d=['judul'=>'Baru','genre'=>'Drama','durasi_menit'=>90,'rating'=>'13+','sinopsis'=>'Uji'];
        $this->post(route('admin.films.store'),$d)->assertSessionHasNoErrors();$f=Film::sole();
        $this->put(route('admin.films.update',$f),['judul'=>'Ganti']+$d)->assertSessionHasNoErrors();$this->assertSame('Ganti',$f->fresh()->judul);
        $studio=$this->studio();$at=now()->addDay()->startOfMinute();
        $this->post(route('admin.schedules.store'),['film_id'=>$f->id,'studio_id'=>$studio->id,'mulai_at'=>$at->toDateTimeString(),'harga_dasar'=>40000])->assertSessionHasNoErrors();
        $s=Showtime::sole();$this->assertEquals($at->copy()->addMinutes(90),$s->selesai_at);
        $this->put(route('admin.schedules.update',$s),['mulai_at'=>$at->copy()->addHour()->toDateTimeString(),'harga_dasar'=>45000])->assertSessionHasNoErrors();
        $this->assertSame(45000,(int)$s->fresh()->harga_dasar);$this->assertEquals($at->copy()->addMinutes(150),$s->fresh()->selesai_at);
    }
    public function test_no_admin_action_can_edit_a_customer_balance():void {
        $u=$this->user();$admin=$this->user('ADMIN',0);$this->actingAs($admin);
        foreach(Route::getRoutes() as $r)if(str_starts_with($r->uri(),'admin'))$this->assertDoesNotMatchRegularExpression('/saldo|wallet|topup|pelanggan/',$r->uri());
        $this->put(route('account.update'),['nama'=>'Admin','email'=>$admin->email,'saldo'=>1,'id'=>$u->id])->assertSessionHasNoErrors();
        $this->assertSame(500000,$u->fresh()->saldo);$this->assertSame(0,$admin->fresh()->saldo);
    }
    /** The evidence table must list all 47 rules, and every test it cites must exist. */
    public function test_evidence_table_matches_the_real_tests():void {
        $doc=file_get_contents(base_path('docs/BUKTI_47_ATURAN.md'));
        preg_match_all('/^\| (BR-\d{3}) \|(.+)$/m',$doc,$m);
        $this->assertSame(array_map(fn($n)=>sprintf('BR-%03d',$n),range(1,47)),$m[1]);
        foreach($m[2] as $i=>$row) {
            $this->assertGreaterThan(0,preg_match_all('/`(\w+Test)::(test_\w+)`/',$row,$t,PREG_SET_ORDER),$m[1][$i].' tidak punya tes');
            foreach($t as [,$class,$name])$this->assertTrue(method_exists('Tests\\Feature\\'.$class,$name),"{$m[1][$i]}: {$class}::{$name} tidak ada");
        }
    }
}
