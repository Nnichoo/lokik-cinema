<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class BalanceTransaction extends Model {
    protected $table='transaksi_saldo';
    protected $fillable=['user_id','pemesanan_id','jenis','jumlah','saldo_setelah','request_key'];
    public function label():string{return match(true){str_starts_with($this->request_key,'WELCOME-')=>'Bonus pendaftaran',$this->jenis==='TOPUP'=>'Top-up',$this->jenis==='PAYMENT'=>'Pembayaran tiket',default=>'Pengembalian dana'};}
    public function booking(){return $this->belongsTo(Booking::class,'pemesanan_id');}
}
