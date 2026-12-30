<?php
namespace App\Http\Controllers;
use App\Models\{Booking,Showtime};
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
class BookingController {
    /** Shared with the API: checks the form, then holds the seats. */
    protected function hold(Request $r,Showtime $showtime,BookingService $service):Booking {
        $data=$r->validate(['kursi'=>'required|array|min:1|max:6','kursi.*'=>'required|integer|distinct|exists:kursi,id']
            +($showtime->film->isAdult()?['usia'=>'accepted']:[]));
        return $service->reserve($r->user(),$showtime,$data['kursi']);
    }
    public function store(Request $r,Showtime $showtime,BookingService $service){
        $booking=$this->hold($r,$showtime,$service);
        return redirect()->route('bookings.show',$booking)->with('success','Kursi ditahan selama 10 menit.');
    }
    public function index(Request $r){
        $lalu=$r->query('lihat')==='lalu';
        // Upcoming: still claims seats and the film has not ended. Everything else is history.
        $upcoming=fn($q)=>$q->open()->whereHas('showtime',fn($s)=>$s->where('selesai_at','>',now()));
        $mine=fn()=>Booking::where('pemesanan.user_id',$r->user()->id);
        $jumlah=$upcoming($mine())->count();
        $q=$lalu?$mine()->whereNotIn('id',$upcoming($mine())->select('id'))->latest('id')
            :$upcoming($mine())->orderBy(\App\Models\Showtime::select('mulai_at')->whereColumn('jadwal.id','pemesanan.jadwal_id'))->orderBy('id');
        $bookings=$q->with(['showtime.film','showtime.studio','details.seat'])->paginate(15)->withQueryString();
        return view('bookings.index',compact('bookings','lalu','jumlah'));
    }
    public function show(Request $r,Booking $booking){abort_unless($booking->user_id===$r->user()->id,403);$booking->load(['showtime.film','showtime.studio','details.seat']);
        if($booking->dibatalkan_oleh==='BIOSKOP'&&!$booking->dilihat_at)$booking->update(['dilihat_at'=>now()]);
        return view('bookings.show',compact('booking'));}
    public function pay(Request $r,Booking $booking,BookingService $service){
        $data=$r->validate(['request_key'=>'required|uuid']);
        $service->pay($r->user(),$booking,$data['request_key']);
        return redirect()->route('bookings.show',$booking)->with('success','Pembayaran berhasil. E-ticket sudah terbit!');
    }
    public function release(Request $r,Booking $booking,BookingService $service){
        $service->release($r->user(),$booking);
        return redirect()->route('seats.show',$booking->jadwal_id)->with('success','Kursi sudah dilepas. Silakan pilih lagi.');
    }
    public function cancel(Request $r,Booking $booking,BookingService $service){
        $service->cancel($r->user(),$booking);
        return redirect()->route('bookings.show',$booking)->with('success','Pembatalan berhasil, saldo dikembalikan 100%.');
    }
}
