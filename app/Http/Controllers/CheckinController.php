<?php
namespace App\Http\Controllers;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\Request;
class CheckinController {
    /** Accepts a typed code, or the full address stored in the QR code. */
    private function find(mixed $input):?Booking {
        return is_string($input)&&preg_match('/LKK-[A-Z0-9]{12}/',strtoupper($input),$m)
            ?Booking::with(['showtime.film','showtime.studio','details.seat','user'])->where('kode_booking',$m[0])->first():null;
    }
    public function index(Request $r){
        $kode=$r->query('kode');
        return view('petugas.index',['dicari'=>is_string($kode)&&trim($kode)!=='','booking'=>$this->find($kode)]);
    }
    public function store(Request $r,BookingService $service){
        $booking=$this->find($r->input('kode'));abort_unless($booking,404);
        $service->checkIn($r->user(),$booking);
        return redirect()->route('checkin.index')->with('success',$booking->showtime->film->judul.': '.$booking->details->count().' orang masuk, kursi '.$booking->details->pluck('seat.kode')->join(', ').'.');
    }
}
