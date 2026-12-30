<?php
namespace App\Support;
use App\Models\{BalanceTransaction,Booking,Film,Showtime,Studio,User};
/** Turns models into the arrays the Java app reads. Nothing private, such as a password hash, may pass through here. */
class ApiData {
    private const TIME='Y-m-d\TH:i:s';
    public static function user(User $u):array {return ['id'=>$u->id,'nama'=>$u->nama,'email'=>$u->email,'role'=>$u->role,'saldo'=>(int)$u->saldo];}
    public static function film(Film $f):array {
        return ['id'=>$f->id,'judul'=>$f->judul,'tahun'=>$f->tahun,'genre'=>$f->genre,'durasi'=>$f->durasi_menit,'rating'=>$f->rating,'dewasa'=>$f->isAdult(),
            'sinopsis'=>$f->sinopsis,'poster'=>PosterArt::url($f),'warna'=>PosterArt::tone($f),'aktif'=>(bool)$f->is_active];
    }
    public static function studio(Studio $s):array {
        return ['id'=>$s->id,'bioskop'=>$s->bioskop,'nama'=>$s->nama,'tipe'=>$s->tipe,'baris'=>$s->baris,'kolom'=>$s->kolom,'aktif'=>(bool)$s->is_active];
    }
    public static function showtime(Showtime $s):array {
        return ['id'=>$s->id,'mulai'=>$s->mulai_at->format(self::TIME),'selesai'=>$s->selesai_at->format(self::TIME),'harga_dasar'=>(int)$s->harga_dasar,
            'aktif'=>(bool)$s->is_active,'studio'=>self::studio($s->studio)]
            +($s->taken_seats_count===null?[]:['sisa'=>$s->seatsLeft()]);
    }
    public static function booking(Booking $b,bool $qr=false):array {
        $b->loadMissing(['showtime.film','showtime.studio','details.seat']);
        return ['id'=>$b->id,'kode'=>$b->kode_booking,'status'=>$b->shownStatus(),'keterangan'=>$b->statusLabel(),'total'=>(int)$b->total,
            'sisa_detik'=>$b->shownStatus()==='PENDING'?max(0,(int)ceil(now()->diffInSeconds($b->expires_at))):0,
            'terpakai'=>$b->dipakai_at?->format(self::TIME),'kursi'=>$b->details->pluck('seat.kode')->all(),
            'film'=>self::film($b->showtime->film),'jadwal'=>self::showtime($b->showtime)]
            +($qr&&$b->status==='PAID'?['qr'=>TicketQr::rows($b)]:[]);
    }
    /** The table stores every amount as positive; here money going out is negative. */
    public static function transaction(BalanceTransaction $t):array {
        return ['id'=>$t->id,'jenis'=>$t->jenis,'keterangan'=>$t->label(),'film'=>$t->booking?->showtime->film->judul,'jumlah'=>$t->jenis==='PAYMENT'?-(int)$t->jumlah:(int)$t->jumlah,
            'saldo_setelah'=>(int)$t->saldo_setelah,'waktu'=>$t->created_at->format(self::TIME)];
    }
}
