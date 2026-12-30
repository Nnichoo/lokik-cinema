<?php
namespace App\Services;
use App\Models\{Booking,BookingDetail,BalanceTransaction,Seat,Showtime,User};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;
class BookingService {
    private function fail(string $message): never {throw ValidationException::withMessages(['booking'=>$message]);}
    private function releaseExpired(array $scheduleIds=[], array $seatIds=[]):void {
        $q=Booking::where('status','PENDING')->where('expires_at','<=',now());
        if ($scheduleIds) $q->whereIn('jadwal_id',$scheduleIds);
        if ($seatIds) $q->whereHas('details',fn($d)=>$d->whereIn('kursi_id',$seatIds)->whereNull('released_at'));
        foreach($q->orderBy('id')->pluck('id') as $id) $this->expireIfDue($id);
    }
    /**
     * Must run inside a transaction. The booking is re-read under a row lock because a
     * payment may have committed since the caller found it; a PAID booking is never expired.
     */
    private function expireIfDue(int $bookingId):bool {
        $b=Booking::whereKey($bookingId)->lockForUpdate()->first();
        if(!$b||$b->status!=='PENDING'||$b->expires_at->isFuture())return false;
        $b->details()->whereNull('released_at')->update(['released_at'=>now()]);
        $b->update(['status'=>'EXPIRED']);
        return true;
    }
    public function expirePending():int {
        $count=0;
        Booking::where('status','PENDING')->where('expires_at','<=',now())->orderBy('id')->chunkById(100,function($batch)use(&$count){
            foreach($batch as $item) if(DB::transaction(fn()=>$this->expireIfDue($item->id),3))$count++;
        });return $count;
    }
    public function reserve(User $user, Showtime $schedule, array $seatIds): Booking {
        $seatIds=array_values(array_unique(array_map('intval',$seatIds)));
        if(count($seatIds)<1||count($seatIds)>6)$this->fail('Pilih 1 sampai 6 kursi.');
        sort($seatIds, SORT_NUMERIC);
        try { return DB::transaction(function()use($user,$schedule,$seatIds){
            // Same lock order as pay() and cancel(): user first, then bookings.
            $user=User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            // One unpaid order per account, so nobody can block a studio with many holds.
            if($hold=$user->activeHold())throw ValidationException::withMessages(['booking'=>'Kamu masih punya pesanan yang belum dibayar. Bayar atau lepas kursinya dulu.'])->redirectTo(route('bookings.show',$hold));
            // Serialize seat claims by locking the studio-specific seat records.
            $seats=Seat::whereIn('id',$seatIds)->orderBy('id')->lockForUpdate()->get();
            if($seats->count()!==count($seatIds)||$seats->contains(fn($s)=>!$s->is_active||$s->studio_id!==$schedule->studio_id))
                $this->fail('Pilihan kursi tidak valid untuk studio ini.');
            // Shared lock: the schedule cannot be deactivated or repriced until this order is saved.
            $s=Showtime::with(['film','studio'])->sharedLock()->findOrFail($schedule->id);
            if(!$s->is_active||!$s->film->is_active||!$s->studio->is_active||$s->mulai_at->lte(now()))
                $this->fail('Jadwal sudah tidak tersedia.');
            $this->releaseExpired([$s->id],$seatIds);
            if(BookingDetail::where('jadwal_id',$s->id)->whereIn('kursi_id',$seatIds)->whereNull('released_at')->exists())
                $this->fail('Ada kursi yang telah dipesan. Silakan perbarui pilihan.');
            $unit=$s->ticketPrice();
            $booking=Booking::create(['kode_booking'=>'LKK-'.strtoupper(Str::random(12)),'user_id'=>$user->id,'jadwal_id'=>$s->id,
                'status'=>'PENDING','total'=>$unit*count($seatIds),'expires_at'=>now()->addMinutes(10)]);
            foreach($seatIds as $id) BookingDetail::create(['pemesanan_id'=>$booking->id,'jadwal_id'=>$s->id,'kursi_id'=>$id,'harga_satuan'=>$unit]);
            return $booking;
        },3); }catch(\Illuminate\Database\UniqueConstraintViolationException $e){$this->fail('Kursi baru saja diambil pengguna lain.');}
    }
    public function pay(User $actor, Booking $source, string $requestKey):Booking {
        $paid=DB::transaction(function()use($actor,$source,$requestKey){
            // All balance changes take the user lock first.
            $user=User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            $b=Booking::whereKey($source->id)->lockForUpdate()->firstOrFail();
            abort_unless($b->user_id===$user->id,403);
            if($b->status==='PAID')return $b;
            if($b->status!=='PENDING')$this->fail('Reservasi tidak dapat dibayar.');
            // Return instead of throwing, so the EXPIRED status is committed, not rolled back.
            if($this->expireIfDue($b->id))return null;
            if($b->showtime->mulai_at->lte(now()))$this->fail('Film telah dimulai.');
            if($user->saldo<$b->total)$this->fail('Saldo tidak mencukupi. Silakan top-up.');
            // Identical request keys cannot create a second balance transaction.
            $existing=BalanceTransaction::where('request_key',$requestKey)->first();
            if($existing)$this->fail('Kunci permintaan sudah digunakan.');
            $user->decrement('saldo',$b->total);
            BalanceTransaction::create(['user_id'=>$user->id,'pemesanan_id'=>$b->id,'jenis'=>'PAYMENT',
                'jumlah'=>$b->total,'saldo_setelah'=>$user->fresh()->saldo,'request_key'=>$requestKey]);
            $b->update(['status'=>'PAID','paid_at'=>now()]);
            return $b;
        },3);
        return $paid??$this->fail('Reservasi kedaluwarsa. Silakan pilih kursi lagi.');
    }
    public function cancel(User $actor, Booking $source):Booking {
        return DB::transaction(function()use($actor,$source){
            $user=User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            $b=Booking::whereKey($source->id)->lockForUpdate()->firstOrFail();
            abort_unless($b->user_id===$user->id,403);
            if($b->status!=='PAID')$this->fail('Pesanan ini tidak bisa dibatalkan.');
            if($b->dipakai_at)$this->fail('Tiket ini sudah dipakai masuk, jadi tidak bisa dibatalkan.');
            if(now()->gt($b->showtime->mulai_at->copy()->subHour()))$this->fail('Pembatalan ditutup 60 menit sebelum tayang.');
            $this->refund($user,$b);
            $this->close($b,'PELANGGAN');
            return $b;
        },3);
    }
    /** Lets the holder in exactly once, even if two staff scan the same ticket together. */
    public function checkIn(User $staff, Booking $source):Booking {
        return DB::transaction(function()use($staff,$source){
            $b=Booking::whereKey($source->id)->lockForUpdate()->firstOrFail();
            if($b->entryState()!=='sah')throw ValidationException::withMessages(['tiket'=>match($b->entryState()){
                'dipakai'=>'Tiket sudah dipakai pukul '.$b->dipakai_at->format('H:i').'.','batal'=>'Tiket sudah dibatalkan.','belum-bayar'=>'Pesanan belum dibayar.',
                'terlalu-awal'=>'Pintu dibuka 60 menit sebelum film mulai.',default=>'Film sudah selesai.'}]);
            $b->update(['dipakai_at'=>now(),'diperiksa_oleh'=>$staff->id]);
            return $b;
        },3);
    }
    /** Gives up an unpaid hold. Never touches a paid ticket, even if payment finished in another tab. */
    public function release(User $actor, Booking $source):Booking {
        return DB::transaction(function()use($actor,$source){
            $user=User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            $b=Booking::whereKey($source->id)->lockForUpdate()->firstOrFail();
            abort_unless($b->user_id===$user->id,403);
            if($b->status==='PAID')$this->fail('Pesanan ini sudah dibayar, jadi kursinya tidak dilepas.');
            if($b->status==='PENDING'&&!$this->expireIfDue($b->id))$this->close($b,'PELANGGAN');
            return $b;
        },3);
    }
    /**
     * Stops selling a schedule. If it has not started, every open order is closed and paid ones are
     * refunded in full, in the same transaction. Returns the number of orders closed.
     */
    public function deactivateShowtime(Showtime $source, bool $cancelOrders):int {
        return DB::transaction(function()use($source,$cancelOrders){
            // Lock order everywhere: users, then schedule, then bookings.
            $open=fn()=>Booking::where('jadwal_id',$source->id)->whereIn('status',['PENDING','PAID']);
            $lockUsers=fn($ids)=>User::whereIn('id',$ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $lockUsers($open()->toBase()->distinct()->pluck('user_id'));
            $s=Showtime::whereKey($source->id)->lockForUpdate()->firstOrFail();
            if(!$s->is_active)return 0;
            $closed=0;
            if($s->mulai_at->isFuture()) {
                $orders=$open()->orderBy('id')->lockForUpdate()->get()->reject(fn($b)=>$this->expireIfDue($b->id));
                if($orders->isNotEmpty()&&!$cancelOrders)
                    throw ValidationException::withMessages(['jadwal'=>"Jadwal ini punya {$orders->count()} pesanan. Tekan tombol nonaktifkan sekali lagi untuk membatalkannya dan mengembalikan saldo pembeli."]);
                $users=$lockUsers($orders->pluck('user_id')->unique());
                foreach($orders as $b) {
                    if($b->status==='PAID')$this->refund($users[$b->user_id],$b);
                    $this->close($b,'BIOSKOP');$closed++;
                }
            }
            $s->update(['is_active'=>false]);
            return $closed;
        },5);
    }
    /** Caller holds the locks on both rows. The unique request key makes a second refund impossible. */
    private function refund(User $user, Booking $b):void {
        $key='REFUND-'.$b->id;
        if(BalanceTransaction::where('request_key',$key)->exists())$this->fail('Refund sudah diproses.');
        $user->increment('saldo',$b->total);
        BalanceTransaction::create(['user_id'=>$user->id,'pemesanan_id'=>$b->id,'jenis'=>'REFUND',
            'jumlah'=>$b->total,'saldo_setelah'=>$user->fresh()->saldo,'request_key'=>$key]);
    }
    private function close(Booking $b, string $by):void {
        $b->details()->whereNull('released_at')->update(['released_at'=>now()]);
        $b->update(['status'=>'CANCELLED','cancelled_at'=>now(),'dibatalkan_oleh'=>$by]);
    }
}
