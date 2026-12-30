<?php
namespace Tests\Feature;
use App\Models\{Booking,User};
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Hash,Notification};
use Tests\TestCase;
class CustomerAccountTest extends TestCase {
    use RefreshDatabase;
    public function test_profile_update_cannot_touch_role_or_balance():void {
        $u=$this->user();$other=$this->user();
        $this->actingAs($u)->put(route('account.update'),['nama'=>'Nama Baru','email'=>'BARU@contoh.test','role'=>'ADMIN','saldo'=>9999999])->assertSessionHasNoErrors();
        $u->refresh();$this->assertSame(['Nama Baru','baru@contoh.test','PELANGGAN',500000],[$u->nama,$u->email,$u->role,$u->saldo]);
        $this->get(route('account.edit'))->assertOk()->assertSee('Nama Baru');
        $this->put(route('account.update'),['nama'=>'X','email'=>$other->email])->assertSessionHasErrors('email');$this->assertSame('Nama Baru',$u->fresh()->nama);
    }
    public function test_password_change_needs_the_old_password_and_confirmation():void {
        $u=$this->user();$this->actingAs($u);$f=fn($a,$b,$c)=>['password_lama'=>$a,'password'=>$b,'password_confirmation'=>$c];
        $this->put(route('account.password'),$f('salah','sandi-baru-1','sandi-baru-1'))->assertSessionHasErrors('password_lama');
        $this->put(route('account.password'),$f('rahasia-uji','sandi-baru-1','beda'))->assertSessionHasErrors('password');
        $this->put(route('account.password'),$f('rahasia-uji','pendek','pendek'))->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('rahasia-uji',$u->fresh()->password));
        $this->put(route('account.password'),$f('rahasia-uji','sandi-baru-1','sandi-baru-1'))->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('sandi-baru-1',$u->fresh()->password));
        $this->get(route('account.edit'))->assertOk();
    }
    public function test_other_devices_are_signed_out_after_a_password_change():void {
        $u=$this->user();$this->post(route('login.store'),['email'=>$u->email,'password'=>'rahasia-uji']);$this->get(route('account.edit'))->assertOk();
        User::whereKey($u->id)->first()->update(['password'=>'diganti-dari-hp']);$this->app['auth']->forgetGuards();
        $this->get(route('account.edit'))->assertRedirect(route('login'));
    }
    public function test_forgotten_password_can_be_reset_once():void {
        Notification::fake();$u=$this->user();$token=null;
        $this->post(route('password.email'),['email'=>$u->email])->assertSessionHas('success');
        Notification::assertSentTo($u,ResetPassword::class,function($n)use(&$token,$u){$token=$n->token;$m=$n->toMail($u);
            return str_contains($m->subject,'andi')&&str_contains($m->actionUrl,'/sandi-baru/');});
        $this->get(route('password.reset',['token'=>$token,'email'=>$u->email]))->assertOk()->assertSee($u->email);
        $d=['token'=>$token,'email'=>$u->email,'password'=>'sandi-baru-2','password_confirmation'=>'sandi-baru-2'];
        $this->post(route('password.update'),['token'=>'palsu']+$d)->assertSessionHasErrors('email');
        $this->post(route('password.update'),$d)->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('sandi-baru-2',$u->fresh()->password));
        $this->post(route('password.update'),$d)->assertSessionHasErrors('email');
    }
    public function test_reset_answer_does_not_reveal_registered_emails():void {
        Notification::fake();$u=$this->user();
        $this->post(route('password.email'),['email'=>$u->email]);$known=session('success');
        $this->post(route('password.email'),['email'=>'tidak-ada@contoh.test'])->assertSessionHasNoErrors();
        $this->assertSame($known,session('success'));Notification::assertCount(1);
    }
    public function test_reset_link_expires_after_sixty_minutes():void {
        Notification::fake();$u=$this->user();$token=null;$this->post(route('password.email'),['email'=>$u->email]);
        Notification::assertSentTo($u,ResetPassword::class,function($n)use(&$token){$token=$n->token;return true;});
        $this->travel(61)->minutes();
        $this->post(route('password.update'),['token'=>$token,'email'=>$u->email,'password'=>'sandi-baru-3','password_confirmation'=>'sandi-baru-3'])->assertSessionHasErrors('email');
    }
    public function test_adult_film_needs_age_confirmation():void {
        $film=$this->film();$film->update(['rating'=>'17+']);$s=$this->showtime($film);$u=$this->user();$this->actingAs($u);
        $this->get(route('seats.show',$s))->assertSee('berusia 17 tahun ke atas');
        $this->post(route('bookings.store',$s),['kursi'=>$this->seatIds($s)])->assertSessionHasErrors('usia');$this->assertSame(0,Booking::count());
        $this->post(route('bookings.store',$s),['kursi'=>$this->seatIds($s),'usia'=>'1'])->assertSessionHasNoErrors();$this->assertSame(1,Booking::count());
        $this->get(route('seats.show',$this->showtime()))->assertDontSee('berusia 17 tahun ke atas');
    }
    public function test_tickets_are_split_into_upcoming_and_history():void {
        $u=$this->user();$a=$this->showtime();$this->pay($u,$this->reserve($u,$a));
        $b=$this->showtime(null,null,now()->addDays(3));$this->pay($u,$this->reserve($u,$b));
        $this->travelTo($a->selesai_at->copy()->addMinute());$this->actingAs($u);
        $this->get(route('bookings.index'))->assertSee($b->film->judul)->assertDontSee($a->film->judul);
        $this->get(route('bookings.index',['lihat'=>'lalu']))->assertSee($a->film->judul)->assertDontSee($b->film->judul);
        $this->get('/bookings?lihat[]=lalu')->assertOk();
    }
}
