<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\BookingController;
use App\Models\{Booking,Showtime};
use App\Services\BookingService;
use App\Support\ApiData;
use Illuminate\Http\Request;
class BookingApi extends BookingController {
    public function store(Request $r,Showtime $showtime,BookingService $service){return response()->json(ApiData::booking($this->hold($r,$showtime,$service)->fresh()),201);}
    public function index(Request $r){return response()->json(parent::index($r)->getData()['bookings']->getCollection()->map(fn($b)=>ApiData::booking($b)));}
    public function show(Request $r,Booking $booking){return response()->json(ApiData::booking(parent::show($r,$booking)->getData()['booking'],true));}
}
