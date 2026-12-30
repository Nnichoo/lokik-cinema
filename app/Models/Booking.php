<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Booking extends Model {
    protected $table='pemesanan';
    protected $fillable=['kode_booking','user_id','jadwal_id','status','total','expires_at','paid_at','cancelled_at','dibatalkan_oleh','dilihat_at','dipakai_at','diperiksa_oleh'];
    protected function casts():array{return ['expires_at'=>'datetime','paid_at'=>'datetime','cancelled_at'=>'datetime','dilihat_at'=>'datetime','dipakai_at'=>'datetime'];}
    /** Orders that still claim seats: paid, or held and not overdue. */
    public function scopeOpen($q){return $q->where(fn($w)=>$w->where('status','PAID')->orWhere(fn($p)=>$p->where('status','PENDING')->where('expires_at','>',now())));}
    /** What door staff should do with this ticket. Entry opens 60 minutes before the show, when cancelling closes. */
    public function entryState():string{
        if($this->status==='CANCELLED')return 'batal';
        if($this->status!=='PAID')return 'belum-bayar';
        if($this->dipakai_at)return 'dipakai';
        if(now()->lt($this->showtime->mulai_at->copy()->subHour()))return 'terlalu-awal';
        return now()->gt($this->showtime->selesai_at)?'selesai':'sah';
    }
    /** A hold past its deadline is shown as expired even before the scheduler has marked it. */
    public function shownStatus():string{return $this->status==='PENDING'&&$this->expires_at->isPast()?'EXPIRED':$this->status;}
    public function statusLabel():string{return match($this->shownStatus()){'PENDING'=>'Menunggu pembayaran','PAID'=>'Lunas','EXPIRED'=>'Kedaluwarsa','CANCELLED'=>$this->dibatalkan_oleh==='BIOSKOP'?'Dibatalkan bioskop':($this->paid_at?'Dibatalkan':'Kursi dilepas')};}
    public function user(){return $this->belongsTo(User::class);}
    public function showtime(){return $this->belongsTo(Showtime::class,'jadwal_id');}
    public function details(){return $this->hasMany(BookingDetail::class,'pemesanan_id');}
}
