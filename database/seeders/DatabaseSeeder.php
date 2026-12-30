<?php
namespace Database\Seeders;
use App\Models\{User,Studio,Seat};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
class DatabaseSeeder extends Seeder {
    public function run():void {
        $password=env('LOKIK_ADMIN_PASSWORD');
        if($password && strlen($password)>=12){
            User::updateOrCreate(['email'=>env('LOKIK_ADMIN_EMAIL','admin@lokik.test')],['nama'=>'Admin Lokik','password'=>Hash::make($password),'role'=>'ADMIN','saldo'=>0]);
            $this->command?->info('Admin created using password provided in environment.');
        } else $this->command?->warn('Admin not created: define LOKIK_ADMIN_PASSWORD (minimum 12 characters) in .env.');
        $studio=Studio::firstOrCreate(['bioskop'=>'Lokik Cinema Surabaya','nama'=>'Studio 1'],['tipe'=>'REGULAR','baris'=>6,'kolom'=>8,'is_active'=>true]);
        foreach(range('A','F') as $label)foreach(range(1,8) as $number)Seat::firstOrCreate(['studio_id'=>$studio->id,'kode'=>$label.$number],['baris_label'=>$label,'nomor'=>$number,'is_active'=>true]);
        $this->call(KatalogSeeder::class);
    }
}
