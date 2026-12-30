<?php
namespace Tests\Feature;
use App\Models\{BalanceTransaction,Booking,Showtime,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;
class AccountAndAdminTest extends TestCase {
    use RefreshDatabase;
    private function filmData($film,int $durasi):array {return [...$film->only('judul','genre','rating','sinopsis'),'durasi_menit'=>$durasi];}
    public function test_registration_gives_welcome_balance_once_and_hashes_password():void {
        $data=['nama'=>'Baru','email'=>'baru@contoh.test','password'=>'rahasia-uji','password_confirmation'=>'rahasia-uji'];
        $this->post(route('register.store'),$data)->assertSessionHasNoErrors();
        $u=User::sole();$this->assertSame(500000,$u->saldo);$this->assertSame('PELANGGAN',$u->role);
        $this->assertTrue(Hash::check('rahasia-uji',$u->password));
        $this->post(route('logout'));
        $this->post(route('register.store'),$data)->assertSessionHasErrors('email');
        $this->assertSame(1,BalanceTransaction::count());
    }
    public function test_topup_is_credited_once_per_request_key():void {
        $u=$this->user(saldo:0);$data=['nominal'=>100000,'request_key'=>(string)Str::uuid()];
        $this->actingAs($u)->post(route('wallet.topup'),$data);$this->actingAs($u)->post(route('wallet.topup'),$data);
        $this->actingAs($u)->post(route('wallet.topup'),['nominal'=>75000,'request_key'=>(string)Str::uuid()])->assertSessionHasErrors('nominal');
        $this->assertSame(100000,$u->fresh()->saldo);$this->assertSame(1,BalanceTransaction::count());
    }
    public function test_admin_cannot_top_up_or_book():void {
        $admin=$this->user('ADMIN',0);$s=$this->showtime();
        $this->actingAs($admin)->post(route('wallet.topup'),['nominal'=>50000,'request_key'=>(string)Str::uuid()])->assertForbidden();
        $this->actingAs($admin)->post(route('bookings.store',$s),['kursi'=>$this->seatIds($s)])->assertForbidden();
        $this->assertSame(0,$admin->fresh()->saldo);$this->assertSame(0,Booking::count());
    }
    public function test_access_is_limited_by_role_and_ownership():void {
        $owner=$this->user();$b=$this->reserve($owner,$this->showtime());$other=$this->user();
        $this->actingAs($other)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($other)->get(route('bookings.show',$b))->assertForbidden();
        $this->pay($other,$b)->assertForbidden();
        $this->actingAs($other)->post(route('bookings.cancel',$b))->assertForbidden();
        auth()->logout();$this->get(route('bookings.index'))->assertRedirect(route('login'));
    }
    public function test_overlapping_schedule_is_rejected_but_back_to_back_is_allowed():void {
        $admin=$this->user('ADMIN');$s=$this->showtime();
        $data=['film_id'=>$s->film_id,'studio_id'=>$s->studio_id,'harga_dasar'=>50000];
        $this->actingAs($admin)->post(route('admin.schedules.store'),$data+['mulai_at'=>$s->selesai_at->copy()->subMinute()->toDateTimeString()])->assertSessionHasErrors('mulai_at');
        $this->actingAs($admin)->post(route('admin.schedules.store'),$data+['mulai_at'=>$s->selesai_at->toDateTimeString()])->assertSessionHasNoErrors();
        $this->assertSame(2,Showtime::count());
    }
    public function test_reactivating_overlapping_schedule_is_rejected():void {
        $admin=$this->user('ADMIN');$a=$this->showtime();$old=$this->showtime($a->film,$a->studio,$a->mulai_at,false);
        $this->actingAs($admin)->patch(route('admin.schedules.toggle',$old))->assertSessionHasErrors('jadwal');
        $this->assertFalse($old->fresh()->is_active);
        $this->actingAs($admin)->patch(route('admin.schedules.toggle',$a))->assertSessionHasNoErrors();
        $this->actingAs($admin)->patch(route('admin.schedules.toggle',$old))->assertSessionHasNoErrors();
        $this->assertTrue($old->fresh()->is_active);
    }
    public function test_duration_change_updates_upcoming_schedules_or_is_rejected_on_overlap():void {
        $admin=$this->user('ADMIN');$a=$this->showtime();$film=$a->film;
        $past=$this->showtime($film,$a->studio,now()->subDays(2));$pastEnd=$past->selesai_at;
        $this->showtime($this->film(),$a->studio,$a->mulai_at->copy()->addMinutes(150));
        $this->actingAs($admin)->put(route('admin.films.update',$film),$this->filmData($film,140))->assertSessionHasNoErrors();
        $this->assertEquals($a->mulai_at->copy()->addMinutes(140),$a->fresh()->selesai_at);
        $this->assertEquals($pastEnd,$past->fresh()->selesai_at);
        $this->actingAs($admin)->put(route('admin.films.update',$film),$this->filmData($film,151))->assertSessionHasErrors('durasi_menit');
        $this->assertSame(140,(int)$film->fresh()->durasi_menit);
        $this->assertEquals($a->mulai_at->copy()->addMinutes(140),$a->fresh()->selesai_at);
    }
    public function test_deactivated_film_keeps_paid_ticket():void {
        $u=$this->user();$s=$this->showtime();$b=$this->reserve($u,$s);$this->pay($u,$b);
        $this->actingAs($this->user('ADMIN'))->patch(route('admin.films.toggle',$s->film));
        $this->get(route('films.show',$s->film))->assertNotFound();
        $this->actingAs($u)->get(route('bookings.show',$b))->assertOk()->assertSee($b->kode_booking);
        $this->actingAs($u)->post(route('bookings.store',$s),['kursi'=>[$this->seatIds($s,2)[1]]])->assertSessionHasErrors('booking');
    }
    public function test_pages_render_for_each_role():void {
        $u=$this->user();$s=$this->showtime();$b=$this->reserve($u,$s);
        foreach([route('films.index'),route('films.show',$s->film),route('seats.show',$s),route('bookings.index'),route('bookings.show',$b),route('wallet.index')] as $url)
            $this->actingAs($u)->get($url)->assertOk();
        $this->actingAs($u)->get(route('wallet.index'))->assertSee('Tambah saldo');
        $admin=$this->user('ADMIN');
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('wallet.index'))->assertOk()->assertDontSee('Tambah saldo');
        $this->actingAs($admin)->get(route('seats.show',$s))->assertOk()->assertSee('Akun admin tidak dapat memesan tiket.');
    }
}
