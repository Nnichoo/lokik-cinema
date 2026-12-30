<?php
namespace Tests\Feature;
use App\Models\{BalanceTransaction,Booking,Film,Showtime,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Auth,Cache,Hash};
use Illuminate\Support\Str;
use Tests\TestCase;
/** The JSON API used by the Java Swing frontend. */
class ApiTest extends TestCase {
    use RefreshDatabase;
    private function token(User $u):string {
        return $this->postJson('/api/login',['email'=>$u->email,'password'=>'rahasia-uji'])->assertOk()->json('token');
    }
    /** Every call must prove who it is by its own token, as in real life. */
    private function api(?string $token,string $method,string $path,array $data=[]) {
        Auth::forgetGuards();
        return $this->json($method,'/api'.$path,$data,$token?['Authorization'=>'Bearer '.$token]:[]);
    }
    public function test_api_menolak_tanpa_token_token_palsu_dan_sesudah_keluar():void {
        $u=$this->user();$token=$this->token($u);
        $s=$this->showtime();
        // The catalogue is open, as on the website. Everything else needs an account.
        $this->api(null,'GET','/films')->assertOk();$this->api(null,'GET','/films/'.$s->film_id)->assertOk();
        foreach(['/akun',"/jadwal/{$s->id}/kursi",'/pesanan','/saldo','/tiket','/admin'] as $path){
            $this->api(null,'GET',$path)->assertUnauthorized();$this->api(Str::random(64),'GET',$path)->assertUnauthorized();
        }
        $this->api($token,'GET','/akun')->assertOk()->assertJson(['email'=>$u->email,'role'=>'PELANGGAN','saldo'=>500000])->assertJsonMissingPath('password');
        $this->api($token,'POST','/logout')->assertOk();
        $this->api($token,'GET','/akun')->assertUnauthorized();
        // Also without an Accept header the answer is JSON, never a redirect to the login page.
        $this->get('/api/akun')->assertUnauthorized()->assertHeader('content-type','application/json');
    }
    public function test_token_api_mati_setelah_kata_sandi_diganti_atau_kedaluwarsa():void {
        $u=$this->user();$token=$this->token($u);
        $u->update(['password'=>Hash::make('sandi-baru-uji')]);
        $this->api($token,'GET','/akun')->assertUnauthorized();
        $u2=$this->user();$token=$this->token($u2);
        $this->travel(13)->hours();
        $this->api($token,'GET','/akun')->assertUnauthorized();
        $this->assertNull(Cache::get('api-token:'.$token),'Token asli tidak boleh tersimpan.');
    }
    public function test_daftar_dan_masuk_lewat_api_memakai_aturan_website():void {
        $data=['nama'=>'Rani','email'=>'Rani@contoh.test','password'=>'rahasia-uji','password_confirmation'=>'rahasia-uji'];
        $r=$this->postJson('/api/register',$data)->assertOk()->assertJsonPath('pengguna.saldo',500000)->assertJsonPath('pengguna.role','PELANGGAN');
        $this->api($r->json('token'),'GET','/saldo')->assertOk()->assertJsonPath('saldo',500000)->assertJsonCount(1,'riwayat');
        $this->postJson('/api/register',$data)->assertStatus(422)->assertJsonValidationErrors('email');
        $this->postJson('/api/login',['email'=>'rani@contoh.test','password'=>'salah'])->assertStatus(422);
        foreach(range(1,8) as $_)$last=$this->postJson('/api/login',['email'=>'rani@contoh.test','password'=>'salah']);
        $last->assertStatus(429);
    }
    public function test_pesan_bayar_dan_batal_lewat_api():void {
        $u=$this->user();$s=$this->showtime();$token=$this->token($u);
        $this->api($token,'GET','/films')->assertOk()->assertJsonPath('film.0.jadwal.0.id',$s->id)->assertJsonPath('film.0.jadwal.0.sisa',8);
        $this->api($token,'GET','/films/'.$s->film_id)->assertOk()->assertJsonPath('jadwal.0.studio.tipe','REGULAR');
        $ids=$this->seatIds($s,2);
        $b=$this->api($token,'POST',"/jadwal/{$s->id}/pesan",['kursi'=>$ids])->assertCreated()->assertJson(['status'=>'PENDING','kursi'=>['A1','A2']]);
        $this->assertGreaterThan(590,$b->json('sisa_detik'));$id=$b->json('id');
        $seats=$this->api($token,'GET',"/jadwal/{$s->id}/kursi")->assertOk()->assertJsonPath('tertunda',$id)->json('kursi');
        $this->assertSame([false,false,true],array_column(array_slice($seats,0,3),'tersedia'));
        $this->api($token,'GET',"/pesanan/$id")->assertOk()->assertJsonMissingPath('qr');
        $key=['request_key'=>(string)Str::uuid()];
        $this->api($token,'POST',"/pesanan/$id/bayar",$key)->assertOk()->assertJsonStructure(['pesan']);
        $this->api($token,'POST',"/pesanan/$id/bayar",$key)->assertOk();
        $total=(int)Booking::find($id)->total;
        $this->assertSame(500000-$total,(int)$u->fresh()->saldo,'Dua kali bayar dengan kunci sama hanya memotong satu kali.');
        $qr=$this->api($token,'GET',"/pesanan/$id")->assertOk()->assertJsonPath('status','PAID')->json('qr');
        $this->assertCount(strlen($qr[0]),$qr);$this->assertStringStartsWith('1111111',$qr[0]);
        $this->api($token,'POST',"/pesanan/$id/batal")->assertOk();
        $this->assertSame(500000,(int)$u->fresh()->saldo);
        $this->api($token,'GET','/pesanan')->assertOk()->assertJsonCount(0);
        $this->api($token,'GET','/pesanan?lihat=lalu')->assertOk()->assertJsonPath('0.status','CANCELLED');
        $this->api($token,'GET','/saldo')->assertOk()->assertJsonCount(2,'riwayat')->assertJsonPath('riwayat.0.saldo_setelah',500000)->assertJsonPath('riwayat.0.jumlah',$total)->assertJsonPath('riwayat.1.jumlah',-$total);
    }
    public function test_api_menolak_kursi_terisi_pesanan_orang_lain_dan_film_dewasa_tanpa_persetujuan():void {
        $a=$this->user();$b=$this->user();$s=$this->showtime();$ta=$this->token($a);$tb=$this->token($b);$ids=$this->seatIds($s);
        $id=$this->api($ta,'POST',"/jadwal/{$s->id}/pesan",['kursi'=>$ids])->assertCreated()->json('id');
        $this->api($tb,'POST',"/jadwal/{$s->id}/pesan",['kursi'=>$ids])->assertStatus(422)->assertJsonStructure(['message']);
        foreach(['GET'=>['','/'],'POST'=>['/bayar','/lepas','/batal']] as $m=>$ends)foreach($ends as $e)
            $this->assertContains($this->api($tb,$m,"/pesanan/$id".rtrim($e,'/'),['request_key'=>(string)Str::uuid()])->status(),[403,404]);
        $this->assertSame('PENDING',Booking::find($id)->status);
        $f=$this->film();$f->update(['rating'=>'17+']);$dewasa=$this->showtime($f);$kursi=$this->seatIds($dewasa);
        $this->api($tb,'POST',"/jadwal/{$dewasa->id}/pesan",['kursi'=>$kursi])->assertStatus(422)->assertJsonValidationErrors('usia');
        $this->api($tb,'POST',"/jadwal/{$dewasa->id}/pesan",['kursi'=>$kursi,'usia'=>true])->assertCreated();
    }
    public function test_topup_lewat_api_hanya_sekali_per_kunci():void {
        $u=$this->user();$token=$this->token($u);$data=['nominal'=>100000,'request_key'=>(string)Str::uuid()];
        foreach([1,2] as $_)$this->api($token,'POST','/saldo/topup',$data)->assertOk()->assertJson(['pesan'=>'Top-up saldo virtual berhasil.']);
        $this->api($token,'POST','/saldo/topup',['nominal'=>999,'request_key'=>(string)Str::uuid()])->assertStatus(422);
        $this->assertSame(600000,(int)$u->fresh()->saldo);$this->assertSame(1,BalanceTransaction::where('user_id',$u->id)->count());
    }
    public function test_hak_akses_api_tiap_peran():void {
        $s=$this->showtime();$t=['PELANGGAN'=>$this->token($this->user()),'PETUGAS'=>$this->token($this->user('PETUGAS',0)),'ADMIN'=>$this->token($this->user('ADMIN',0))];
        $boleh=['/saldo'=>['PELANGGAN'],'/pesanan'=>['PELANGGAN'],'/admin'=>['ADMIN'],'/admin/pesanan'=>['ADMIN'],'/admin/laporan'=>['ADMIN'],'/films'=>array_keys($t)];
        foreach($boleh as $path=>$roles)foreach($t as $role=>$token)$this->assertSame(in_array($role,$roles)?200:403,$this->api($token,'GET',$path)->status(),"$role $path");
        foreach(['PELANGGAN','PETUGAS'] as $role)$this->api($t[$role],'PATCH',"/admin/films/{$s->film_id}/toggle")->assertForbidden();
        $this->api($t['PELANGGAN'],'GET','/tiket?kode=LKK-AAAAAAAAAAAA')->assertForbidden();
        $this->api($t['ADMIN'],'POST',"/jadwal/{$s->id}/pesan",['kursi'=>$this->seatIds($s)])->assertForbidden();
        $this->assertTrue((bool)Film::find($s->film_id)->is_active);
    }
    public function test_admin_mengelola_film_dan_jadwal_lewat_api():void {
        $token=$this->token($this->user('ADMIN',0));$studio=$this->studio();
        $film=['judul'=>'Film API','tahun'=>2026,'genre'=>'Drama','durasi_menit'=>100,'rating'=>'13+','sinopsis'=>'Uji API'];
        $this->api($token,'POST','/admin/films',$film)->assertOk()->assertJson(['pesan'=>'Film berhasil ditambahkan.']);
        $id=Film::where('judul','Film API')->value('id');
        $this->api($token,'PUT',"/admin/films/$id",['judul'=>'Film Baru']+$film)->assertOk();
        $this->api($token,'POST','/admin/films',['judul'=>'']+$film)->assertStatus(422)->assertJsonValidationErrors('judul');
        $jadwal=['film_id'=>$id,'studio_id'=>$studio->id,'mulai_at'=>now()->addDay()->format('Y-m-d H:i'),'harga_dasar'=>50000];
        $this->api($token,'POST','/admin/jadwal',$jadwal)->assertOk();
        $this->api($token,'POST','/admin/jadwal',$jadwal)->assertStatus(422)->assertJsonValidationErrors('mulai_at');
        $sid=Showtime::value('id');
        $this->api($token,'PATCH',"/admin/jadwal/$sid/toggle",['aktif'=>false])->assertOk();
        $this->assertFalse((bool)Showtime::find($sid)->is_active);
        $this->api($token,'GET','/admin')->assertOk()->assertJsonPath('film.0.judul','Film Baru')->assertJsonPath('jadwal.0.aktif',false)->assertJsonPath('ringkasan.films',1);
        $this->api($token,'PATCH',"/admin/films/$id/toggle")->assertOk();
        $this->assertFalse((bool)Film::find($id)->is_active);
    }
    public function test_petugas_memeriksa_tiket_dan_admin_melihat_laporan():void {
        $u=$this->user();$s=$this->showtime(null,null,now()->addMinutes(10));$b=$this->reserve($u,$s);$this->pay($u,$b);
        $petugas=$this->token($this->user('PETUGAS',0));$admin=$this->token($this->user('ADMIN',0));
        $this->api($petugas,'GET','/tiket?kode=LKK-TIDAKADAAAAA')->assertNotFound();
        $this->api($petugas,'GET','/tiket?kode='.$b->kode_booking)->assertOk()->assertJson(['kode'=>$b->kode_booking,'pemesan'=>'Uji','terpakai'=>null]);
        $this->api($petugas,'POST','/tiket/masuk',['kode'=>$b->kode_booking])->assertOk()->assertJsonStructure(['pesan']);
        $this->api($petugas,'POST','/tiket/masuk',['kode'=>$b->kode_booking])->assertStatus(422);
        $this->assertNotNull($b->fresh()->dipakai_at);
        $this->api($admin,'GET','/admin/pesanan?status=PAID')->assertOk()->assertJsonPath('jumlah',1)->assertJsonPath('pesanan.0.email',$u->email);
        $this->api($admin,'GET','/admin/laporan')->assertOk()->assertJsonPath('tiket',1)->assertJsonPath('pendapatan',(int)$b->fresh()->total)->assertJsonPath('film.0.judul',$s->film->judul);
        $this->api($admin,'GET','/admin/laporan?format=csv')->assertOk()->assertHeader('content-type','application/json');
    }
}
