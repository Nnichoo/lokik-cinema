<?php
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Services\{BookingService,ScheduleFiller};
Artisan::command('lokik:expire', function (BookingService $service) {
    $count = $service->expirePending();
    $this->info("Expired {$count} reservations");
})->purpose('Release reservations that have passed their 10-minute deadline');
Schedule::command('lokik:expire')->everyMinute()->withoutOverlapping();

Artisan::command('lokik:jadwal {--hari=7 : Berapa hari ke depan yang diisi}', function (ScheduleFiller $filler) {
    $this->info($filler->fill(max(1,min(31,(int)$this->option('hari')))).' jadwal baru dibuat');
})->purpose('Isi hari studio yang masih kosong dengan film aktif');
Schedule::command('lokik:jadwal')->dailyAt('00:05')->withoutOverlapping()->when(fn () => config('lokik.jadwal_otomatis'));
