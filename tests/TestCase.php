<?php
namespace Tests;
use App\Models\{Booking,Film,Seat,Showtime,Studio,User};
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;
abstract class TestCase extends BaseTestCase {
    /** Run Artisan commands for real; mocked console output would need the Mockery package. */
    public $mockConsoleOutput=false;
    /** Tests wipe their database, so refuse to run on anything that is not a test database. */
    public function createApplication() {
        $app=parent::createApplication();
        $name=(string)$app['config']->get('database.connections.mysql.database');
        if(!preg_match('/_test(_\d+)?$/',$name)) {
            fwrite(STDERR,"DIBATALKAN: tes hanya boleh memakai database berakhiran _test, bukan '{$name}'.\n");
            exit(1);
        }
        return $app;
    }
    /** Switching user inside one test must not look like a stolen session to AuthenticateSession. */
    public function actingAs(\Illuminate\Contracts\Auth\Authenticatable $user,$guard=null) {
        $this->app['session']->forget('password_hash_web');
        return parent::actingAs($user,$guard);
    }
    protected function user(string $role='PELANGGAN',int $saldo=500000):User {
        return User::create(['nama'=>'Uji','email'=>Str::random(12).'@contoh.test','password'=>'rahasia-uji','role'=>$role,'saldo'=>$saldo]);
    }
    protected function film(int $durasi=120):Film {
        return Film::create(['judul'=>'Film '.Str::random(5),'genre'=>'Drama','durasi_menit'=>$durasi,'rating'=>'13+','sinopsis'=>'Uji','is_active'=>true]);
    }
    protected function studio(string $tipe='REGULAR',int $kursi=8):Studio {
        $studio=Studio::create(['bioskop'=>'Bioskop Uji','nama'=>'Studio '.Str::random(5),'tipe'=>$tipe,'baris'=>1,'kolom'=>$kursi,'is_active'=>true]);
        foreach(range(1,$kursi) as $n)Seat::create(['studio_id'=>$studio->id,'kode'=>'A'.$n,'baris_label'=>'A','nomor'=>$n,'is_active'=>true]);
        return $studio;
    }
    protected function showtime(?Film $film=null,?Studio $studio=null,$mulai=null,bool $aktif=true):Showtime {
        $film??=$this->film();$studio??=$this->studio();$mulai=($mulai??now()->addDay())->copy()->startOfSecond();
        return Showtime::create(['film_id'=>$film->id,'studio_id'=>$studio->id,'mulai_at'=>$mulai,
            'selesai_at'=>$mulai->copy()->addMinutes($film->durasi_menit),'harga_dasar'=>50000,'is_active'=>$aktif]);
    }
    protected function seatIds(Showtime $s,int $jumlah=1):array {
        return Seat::where('studio_id',$s->studio_id)->orderBy('id')->limit($jumlah)->pluck('id')->all();
    }
    protected function reserve(User $user,Showtime $s,int $jumlah=1):Booking {
        $this->actingAs($user)->post(route('bookings.store',$s),['kursi'=>$this->seatIds($s,$jumlah)])->assertSessionHasNoErrors();
        return Booking::where('user_id',$user->id)->latest('id')->firstOrFail();
    }
    protected function pay(User $user,Booking $b,?string $key=null) {
        return $this->actingAs($user)->post(route('bookings.pay',$b),['request_key'=>$key??(string)Str::uuid()]);
    }
}
