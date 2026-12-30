<?php
namespace Tests\Feature;
use App\Models\Booking;
use App\Support\TicketQr;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class CheckinTest extends TestCase {
    use RefreshDatabase;
    private function paid(int $menit=30,int $jumlah=1):Booking {
        $u=$this->user();$b=$this->reserve($u,$this->showtime(null,null,now()->addMinutes($menit)),$jumlah);$this->pay($u,$b)->assertSessionHasNoErrors();return $b->fresh();
    }
    private function look(Booking $b) {return $this->actingAs($this->user('PETUGAS',0))->get(route('checkin.index',['kode'=>$b->kode_booking]))->assertOk();}
    private function enter(Booking $b) {return $this->actingAs($this->user('PETUGAS',0))->post(route('checkin.store'),['kode'=>$b->kode_booking]);}
    public function test_valid_ticket_is_admitted_once_and_recorded():void {
        $b=$this->paid(30,2);$this->look($b)->assertSee('Tiket sah')->assertSee('Izinkan 2 orang masuk');
        $this->assertNull($b->fresh()->dipakai_at);
        $this->enter($b)->assertSessionHasNoErrors();$b->refresh();
        $this->assertNotNull($b->dipakai_at);$this->assertNotNull($b->diperiksa_oleh);
        $this->look($b)->assertSee('Sudah dipakai')->assertDontSee('Izinkan');
        $this->enter($b)->assertSessionHasErrors('tiket');
    }
    public function test_unpaid_cancelled_early_and_finished_tickets_are_refused():void {
        $u=$this->user();$unpaid=$this->reserve($u,$this->showtime(null,null,now()->addMinutes(40)));
        $this->look($unpaid)->assertSee('Belum dibayar');$this->enter($unpaid)->assertSessionHasErrors('tiket');
        $early=$this->paid(180);$this->look($early)->assertSee('Belum waktunya masuk');$this->enter($early)->assertSessionHasErrors('tiket');
        $this->actingAs($early->user)->post(route('bookings.cancel',$early))->assertSessionHasNoErrors();
        $this->look($early)->assertSee('Tiket dibatalkan');$this->enter($early)->assertSessionHasErrors('tiket');
        $late=$this->paid(30);$this->travel(5)->hours();$this->look($late)->assertSee('Film sudah selesai');$this->enter($late)->assertSessionHasErrors('tiket');
        $this->assertSame(0,Booking::whereNotNull('dipakai_at')->count());
    }
    public function test_entry_opens_exactly_sixty_minutes_before():void {
        $b=$this->paid(120);$s=$b->showtime;
        $this->travelTo($s->mulai_at->copy()->subMinutes(60)->subSecond());$this->enter($b)->assertSessionHasErrors('tiket');
        $this->travelTo($s->mulai_at->copy()->subMinutes(60));$this->enter($b)->assertSessionHasNoErrors();
    }
    public function test_used_ticket_cannot_be_refunded():void {
        $b=$this->paid(120);$this->travelTo($b->showtime->mulai_at->copy()->subMinutes(60));$this->enter($b);
        $this->actingAs($b->user)->post(route('bookings.cancel',$b))->assertSessionHasErrors();
        $this->assertSame('PAID',$b->fresh()->status);$this->assertSame(450000,$b->user->fresh()->saldo);
        $this->actingAs($b->user)->get(route('bookings.show',$b))->assertOk()->assertSee('Sudah dipakai')->assertDontSee('Batalkan tiket');
    }
    public function test_unknown_and_malformed_codes_do_not_break_the_page():void {
        $this->actingAs($this->user('PETUGAS',0));
        foreach(['LKK-TIDAKADA0000','<script>','%'] as $k)$this->get(route('checkin.index',['kode'=>$k]))->assertOk()->assertSee('Tiket tidak ditemukan');
        $this->get('/petugas?kode[]=x')->assertOk();$this->post(route('checkin.store'),['kode'=>['x']])->assertNotFound();
    }
    public function test_staff_may_only_check_tickets():void {
        $b=$this->paid();
        $this->actingAs($b->user)->get(route('checkin.index'))->assertForbidden();$this->post(route('checkin.store'),['kode'=>$b->kode_booking])->assertForbidden();
        $this->actingAs($this->user('ADMIN'))->get(route('checkin.index'))->assertOk();
        $this->actingAs($this->user('PETUGAS',0));
        foreach(['admin.dashboard','admin.report','admin.orders','admin.staff'] as $r)$this->get(route($r))->assertForbidden();
        $s=$this->showtime();$this->post(route('bookings.store',$s),['kursi'=>$this->seatIds($s)])->assertForbidden();
        $this->get(route('seats.show',$s))->assertOk()->assertSee('Akun petugas tidak dapat memesan tiket.');
    }
    public function test_qr_appears_only_on_paid_tickets():void {
        $u=$this->user();$b=$this->reserve($u,$this->showtime());
        $this->actingAs($u)->get(route('bookings.show',$b))->assertDontSee('Kode QR tiket');
        $this->pay($u,$b);$this->actingAs($u)->get(route('bookings.show',$b))->assertSee('Kode QR tiket');
        $this->assertStringContainsString('<svg',TicketQr::svg($b));
    }
    public function test_login_sends_staff_to_the_ticket_page():void {
        $p=$this->user('PETUGAS',0);$this->post(route('login.store'),['email'=>$p->email,'password'=>'rahasia-uji'])->assertRedirect(route('checkin.index'));
    }
}
