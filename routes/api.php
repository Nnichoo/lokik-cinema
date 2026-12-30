<?php
use App\Http\Controllers\{AdminController,AdminOperationsController,BookingController,CheckinController,WalletController};
use App\Http\Controllers\Api\{AdminApi,AuthApi,BookingApi,CinemaApi};
use Illuminate\Support\Facades\Route;
// JSON for the Java Swing frontend (frontend-java). Every address starts with /api.
Route::name('api.')->middleware('json')->group(function(){
    Route::post('/login',[AuthApi::class,'login'])->middleware('throttle:8,1')->name('login');
    Route::post('/register',[AuthApi::class,'register'])->middleware('throttle:5,1')->name('register');
    Route::get('/films',[CinemaApi::class,'index'])->name('films');
    Route::get('/films/{film}',[CinemaApi::class,'show'])->name('films.show');
    Route::middleware('auth:api')->group(function(){
        Route::get('/akun',[AuthApi::class,'me'])->name('me');
        Route::post('/logout',[AuthApi::class,'logout'])->name('logout');
        Route::get('/jadwal/{showtime}/kursi',[CinemaApi::class,'seats'])->name('seats');
        Route::middleware('pelanggan')->group(function(){
            Route::post('/jadwal/{showtime}/pesan',[BookingApi::class,'store'])->name('bookings.store');
            Route::get('/pesanan',[BookingApi::class,'index'])->name('bookings');
            Route::get('/pesanan/{booking}',[BookingApi::class,'show'])->name('bookings.show');
            Route::post('/pesanan/{booking}/bayar',[BookingController::class,'pay'])->name('bookings.pay');
            Route::post('/pesanan/{booking}/lepas',[BookingController::class,'release'])->name('bookings.release');
            Route::post('/pesanan/{booking}/batal',[BookingController::class,'cancel'])->name('bookings.cancel');
            Route::get('/saldo',[AuthApi::class,'wallet'])->name('wallet');
            Route::post('/saldo/topup',[WalletController::class,'topup'])->name('wallet.topup');
        });
        Route::middleware('petugas')->group(function(){
            Route::get('/tiket',[AdminApi::class,'ticket'])->name('ticket');
            Route::post('/tiket/masuk',[CheckinController::class,'store'])->name('ticket.admit');
        });
        Route::prefix('admin')->middleware('admin')->group(function(){
            Route::get('/',[AdminApi::class,'dashboard'])->name('admin');
            Route::get('/pesanan',[AdminApi::class,'orders'])->name('admin.orders');
            Route::get('/laporan',[AdminApi::class,'report'])->name('admin.report');
            Route::post('/films',[AdminController::class,'filmStore'])->name('admin.films.store');
            Route::put('/films/{film}',[AdminController::class,'filmUpdate'])->name('admin.films.update');
            Route::patch('/films/{film}/toggle',[AdminController::class,'filmToggle'])->name('admin.films.toggle');
            Route::post('/jadwal',[AdminController::class,'scheduleStore'])->name('admin.schedules.store');
            Route::post('/jadwal/isi',[AdminOperationsController::class,'fillSchedules'])->name('admin.schedules.fill');
            Route::patch('/jadwal/{showtime}/toggle',[AdminController::class,'scheduleToggle'])->name('admin.schedules.toggle');
        });
    });
});
