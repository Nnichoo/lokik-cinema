<?php
namespace Tests\Feature;
use App\Models\{BalanceTransaction,Booking};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;
class OrderFlowTest extends TestCase {
    use RefreshDatabase;
    private function off($s,array $data=[]) {return $this->actingAs($this->user('ADMIN'))->patch(route('admin.schedules.toggle',$s),['aktif'=>0]+$data);}
    public function test_customer_can_release_an_unpaid_hold_immediately():void {
        $u=$this->user();$s=$this->showtime();$b=$this->reserve($u,$s,2);
        $this->actingAs($u)->get(route('bookings.show',$b))->assertSee('Lepas kursi');
        $this->actingAs($u)->post(route('bookings.release',$b))->assertSessionHasNoErrors()->assertRedirect(route('seats.show',$s));
        $b->refresh();$this->assertSame('CANCELLED',$b->status);$this->assertSame('Kursi dilepas',$b->statusLabel());
        $this->assertSame(500000,$u->fresh()->saldo);$this->assertSame(0,BalanceTransaction::count());
        $this->actingAs($u)->get(route('bookings.show',$b))->assertOk()->assertSee('saldomu tidak terpotong');
        $this->pay($u,$b)->assertSessionHasErrors('booking');
        $this->reserve($this->user(),$s,2);
    }
    public function test_release_never_touches_paid_or_foreign_orders():void {
        $u=$this->user();$b=$this->reserve($u,$this->showtime());
        $this->actingAs($this->user())->post(route('bookings.release',$b))->assertForbidden();
        $this->pay($u,$b);
        $this->actingAs($u)->post(route('bookings.release',$b))->assertSessionHasErrors('booking');
        $this->assertSame('PAID',$b->fresh()->status);$this->assertSame(450000,$u->fresh()->saldo);
    }
    public function test_only_one_unpaid_order_per_account():void {
        $u=$this->user();$first=$this->reserve($u,$this->showtime());$s=$this->showtime();$try=['kursi'=>$this->seatIds($s)];
        $this->actingAs($u)->post(route('bookings.store',$s),$try)->assertSessionHasErrors('booking')->assertRedirect(route('bookings.show',$first));
        $this->actingAs($u)->get(route('seats.show',$s))->assertOk()->assertSee('Buka pesanan')->assertSee('Kursimu ditahan sampai');
        $this->assertSame(1,Booking::count());
        $this->pay($u,$first);$second=$this->reserve($u,$s);
        $this->travel(11)->minutes();$this->assertNotSame($second->id,$this->reserve($u,$this->showtime())->id);
    }
    public function test_deactivating_a_sold_schedule_needs_confirmation_then_refunds_everyone():void {
        $s=$this->showtime();$paid=$this->user();$held=$this->user();$b=$this->reserve($paid,$s,2);$this->pay($paid,$b);
        $seat=$this->seatIds($s,3)[2];$this->actingAs($held)->post(route('bookings.store',$s),['kursi'=>[$seat]]);
        $this->off($s)->assertSessionHasErrors('jadwal');
        $this->assertTrue($s->fresh()->is_active);$this->assertSame('PAID',$b->fresh()->status);
        $this->off($s,['batalkan_pesanan'=>1])->assertSessionHasNoErrors();$this->off($s,['batalkan_pesanan'=>1])->assertSessionHasNoErrors();
        $this->assertFalse($s->fresh()->is_active);$this->assertSame(2,Booking::where('status','CANCELLED')->where('dibatalkan_oleh','BIOSKOP')->count());
        $this->assertSame(500000,$paid->fresh()->saldo);$this->assertSame(500000,$held->fresh()->saldo);
        $this->assertSame(1,BalanceTransaction::where('jenis','REFUND')->count());
        $this->actingAs($paid)->get('/')->assertSee('Bioskop membatalkan jadwal');
        $this->actingAs($paid)->get(route('bookings.show',$b))->assertSee('Bioskop membatalkan jadwal ini.')->assertSee('Rp100.000');
        $this->actingAs($paid)->get('/')->assertDontSee('Bioskop membatalkan jadwal');
    }
    public function test_cinema_refund_ignores_customer_cutoff_but_not_a_started_show():void {
        $soon=$this->showtime(null,null,now()->addMinutes(30));$u=$this->user();$this->pay($u,$this->reserve($u,$soon));
        $this->off($soon,['batalkan_pesanan'=>1])->assertSessionHasNoErrors();$this->assertSame(500000,$u->fresh()->saldo);
        $s=$this->showtime();$b=$this->reserve($u,$s);$this->pay($u,$b);$this->travelTo($s->mulai_at->copy()->addMinute());
        $this->off($s,['batalkan_pesanan'=>1])->assertSessionHasNoErrors();
        $this->assertFalse($s->fresh()->is_active);$this->assertSame('PAID',$b->fresh()->status);$this->assertSame(450000,$u->fresh()->saldo);
    }
    public function test_admin_sees_sold_orders_and_film_deactivation_keeps_tickets():void {
        $s=$this->showtime();$u=$this->user();$b=$this->reserve($u,$s);$this->pay($u,$b);$admin=$this->user('ADMIN');
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Batalkan 1 pesanan');
        $this->actingAs($admin)->patch(route('admin.films.toggle',$s->film))->assertSessionHas('success',fn($m)=>str_contains($m,'1 jadwal yang tiketnya sudah terjual tetap berjalan'));
        $this->assertSame('PAID',$b->fresh()->status);
    }
}
