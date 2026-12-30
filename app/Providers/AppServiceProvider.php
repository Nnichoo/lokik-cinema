<?php
namespace App\Providers;
use App\Support\ApiToken;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\{Auth,Blade,View};
use Illuminate\Support\ServiceProvider;
class AppServiceProvider extends ServiceProvider {
    public function register(): void {}
    public function boot(): void {
        date_default_timezone_set('Asia/Jakarta');
        // The Java app signs in with a bearer token instead of a session cookie.
        config(['auth.guards.api'=>['driver'=>'lokik-token']]);
        Auth::viaRequest('lokik-token',fn($request)=>ApiToken::user($request->bearerToken()));
        Paginator::defaultView('partials.pagination');
        // Reminders shown on every page: an unpaid order, and orders the cinema cancelled.
        View::composer('layouts.app',function($view){
            $user=auth()->user();$customer=$user?->role==='PELANGGAN';
            $view->with(['tertunda'=>$customer?$user->activeHold():null,
                'batalBioskop'=>$customer?$user->bookings()->with('showtime.film')->where('dibatalkan_oleh','BIOSKOP')->whereNull('dilihat_at')->latest('id')->get():collect()]);
        });
        ResetPassword::toMailUsing(fn($user,$token)=>(new MailMessage)->subject('Buat kata sandi baru Lokik.Id')->greeting('Halo '.$user->nama.',')
            ->line('Kami menerima permintaan untuk membuat kata sandi baru di akunmu.')->action('Buat kata sandi baru',route('password.reset',['token'=>$token,'email'=>$user->email]))
            ->line('Tautan ini berlaku 60 menit. Kalau kamu tidak memintanya, abaikan email ini.')->salutation('Lokik.Id'));
        Blade::directive('rupiah',fn($x)=>"<?php echo 'Rp'.number_format($x,0,',','.'); ?>");
    }
}
