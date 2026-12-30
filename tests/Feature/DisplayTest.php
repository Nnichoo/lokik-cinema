<?php
namespace Tests\Feature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class DisplayTest extends TestCase {
    use RefreshDatabase;
    public function test_search_matches_title_or_genre_and_treats_wildcards_literally():void {
        $a=$this->film();$a->update(['judul'=>'Ombak Selatan','genre'=>'Horor']);$b=$this->film();$b->update(['judul'=>'Pasar Malam']);
        $this->get('/?cari=ombak')->assertOk()->assertSee('Ombak Selatan')->assertDontSee('Pasar Malam');
        $this->get('/?cari=horor')->assertSee('Ombak Selatan');
        $this->get('/?cari=%25')->assertOk()->assertSee('Tidak ada film yang cocok.');
        $this->get('/?cari[]=x')->assertOk();
    }
    public function test_home_only_offers_bookable_showtimes():void {
        $s=$this->showtime();$s->studio->update(['is_active'=>false]);
        $this->get('/')->assertOk()->assertSee('Belum ada jadwal')->assertDontSee(route('seats.show',$s));
        $s->studio->update(['is_active'=>true]);
        $this->get('/')->assertSee(route('seats.show',$s));
    }
    public function test_overdue_hold_is_shown_as_expired_before_scheduler_runs():void {
        $u=$this->user();$b=$this->reserve($u,$this->showtime());$this->travel(11)->minutes();
        $this->actingAs($u)->get(route('bookings.show',$b))->assertOk()->assertSee('Waktu bayar habis')->assertDontSee('id="countdown"',false);
        $this->actingAs($u)->get(route('bookings.index',['lihat'=>'lalu']))->assertSee('Kedaluwarsa');
    }
    public function test_insufficient_balance_offers_top_up_instead_of_pay():void {
        $u=$this->user(saldo:20000);$b=$this->reserve($u,$this->showtime());
        $this->actingAs($u)->get(route('bookings.show',$b))->assertSee('Saldomu kurang Rp30.000.')->assertDontSee(route('bookings.pay',$b));
    }
    public function test_messages_and_error_pages_are_indonesian():void {
        $this->post(route('login.store'),[])->assertSessionHasErrors(['email'=>'Email wajib diisi.','password'=>'Kata sandi wajib diisi.']);
        $this->get('/tidak-ada')->assertNotFound()->assertSee('Halaman tidak ditemukan');
        $this->actingAs($this->user())->get(route('admin.dashboard'))->assertForbidden()->assertSee('Kamu tidak punya akses');
    }
    public function test_admin_form_keeps_input_after_a_failed_submit():void {
        $admin=$this->user('ADMIN');$film=$this->film();
        $this->actingAs($admin)->from(route('admin.dashboard'))->followingRedirects()
            ->post(route('admin.films.store'),['_form'=>'film-baru','judul'=>'Judul Tertahan','durasi_menit'=>0])
            ->assertOk()->assertSee('value="Judul Tertahan"',false)->assertSee('value="'.$film->judul.'"',false);
    }
    public function test_links_use_https_behind_the_local_share_tunnel_only():void {
        $this->showtime();
        $links=function(string $ip){
            $html=$this->withServerVariables(['REMOTE_ADDR'=>$ip])->get('/',['X-Forwarded-Proto'=>'https'])->assertOk()->getContent();
            preg_match_all('/(?:href|src|action)="(https?):/',$html,$m);return array_values(array_unique($m[1]));
        };
        // The outsider goes first: after an HTTPS page the test client itself keeps using https addresses.
        $this->assertSame(['http'],$links('203.0.113.9'));$this->assertSame(['https'],$links('127.0.0.1'));
    }
}
