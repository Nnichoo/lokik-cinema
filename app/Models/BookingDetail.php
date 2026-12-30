<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class BookingDetail extends Model {
    protected $table='detail_pemesanan';
    protected $fillable=['pemesanan_id','jadwal_id','kursi_id','harga_satuan','released_at'];
    protected function casts():array{return ['released_at'=>'datetime'];}
    public function booking(){return $this->belongsTo(Booking::class,'pemesanan_id');}
    public function seat(){return $this->belongsTo(Seat::class,'kursi_id');}
}
