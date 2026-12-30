<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Showtime extends Model {
    protected $table='jadwal';
    protected $fillable=['film_id','studio_id','mulai_at','selesai_at','harga_dasar','is_active'];
    protected function casts():array{return ['mulai_at'=>'datetime','selesai_at'=>'datetime','is_active'=>'boolean'];}
    public function film(){return $this->belongsTo(Film::class);}
    public function studio(){return $this->belongsTo(Studio::class);}
    public function bookings(){return $this->hasMany(Booking::class,'jadwal_id');}
    /** Seats that are paid for or held by a reservation whose deadline has not passed. */
    public function takenSeats(){return $this->hasMany(BookingDetail::class,'jadwal_id')->whereNull('released_at')
        ->whereHas('booking',fn($q)=>$q->open());}
    /** Bookable from now on, with the counts seatsLeft() needs. */
    public function scopeBookable($q){return $q->where('is_active',true)->where('mulai_at','>',now())
        ->whereHas('studio',fn($s)=>$s->where('is_active',true))
        ->with(['studio'=>fn($s)=>$s->withCount(['seats'=>fn($k)=>$k->where('is_active',true)])])->withCount('takenSeats')->orderBy('mulai_at');}
    public function seatsLeft():int{return max(0,$this->studio->seats_count-$this->taken_seats_count);}
    public function seatsLabel():string{$n=$this->seatsLeft();return $n===0?'Penuh':($n<=10?"Sisa {$n} kursi":"{$n} kursi kosong");}
    public function dayLabel():string{return self::labelFor($this->mulai_at);}
    public static function labelFor(\Carbon\CarbonInterface $day):string{return $day->isToday()?'Hari ini':($day->isTomorrow()?'Besok':$day->translatedFormat('l, j M'));}
    public function ticketPrice():int{return (int)round($this->harga_dasar * $this->studio->multiplier());}
}
