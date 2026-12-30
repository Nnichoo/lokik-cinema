<?php
namespace App\Http\Controllers;
use App\Models\{Booking,BookingDetail,Seat,Studio,User};
use App\Services\ScheduleFiller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
class AdminOperationsController {
    public function orders(Request $r){
        $text=fn($k)=>is_string($r->query($k))?trim(mb_substr($r->query($k),0,100)):'';
        $cari=$text('cari');$status=in_array($text('status'),['PENDING','PAID','EXPIRED','CANCELLED'],true)?$text('status'):'';
        $like='%'.addcslashes($cari,'%_\\').'%';
        $pesanan=Booking::with(['user','showtime.film','showtime.studio','details.seat'])
            ->when($cari!=='',fn($q)=>$q->where(fn($w)=>$w->where('kode_booking','like',$like)->orWhereHas('user',fn($u)=>$u->where('nama','like',$like)->orWhere('email','like',$like))))
            // An overdue hold counts as expired even before the scheduler has marked it.
            ->when(in_array($status,['PAID','CANCELLED'],true),fn($q)=>$q->where('status',$status))
            ->when($status==='PENDING',fn($q)=>$q->where('status','PENDING')->where('expires_at','>',now()))
            ->when($status==='EXPIRED',fn($q)=>$q->where(fn($w)=>$w->where('status','EXPIRED')->orWhere(fn($p)=>$p->where('status','PENDING')->where('expires_at','<=',now()))))
            ->latest('id')->paginate(20)->withQueryString();
        return view('admin.pesanan',compact('pesanan','cari','status'));
    }
    public function fillSchedules(ScheduleFiller $filler){
        $n=$filler->fill(7);
        return back()->with('success',$n?"{$n} jadwal baru dibuat untuk 7 hari ke depan.":'Tujuh hari ke depan sudah terisi.');
    }
    public function seats(Studio $studio){return view('admin.kursi',['studio'=>$studio->load('seats')]);}
    public function seatsUpdate(Request $r,Studio $studio){
        $d=$r->validate(['rusak'=>'nullable|array','rusak.*'=>'integer']);
        $n=DB::transaction(function()use($studio,$d){
            // reserve() locks the same seat rows, so a seat cannot be sold while it is being closed.
            $seats=Seat::where('studio_id',$studio->id)->orderBy('id')->lockForUpdate()->get();
            $broken=$seats->whereIn('id',array_map('intval',$d['rusak']??[]));
            $sold=BookingDetail::with('seat')->whereIn('kursi_id',$broken->where('is_active',true)->pluck('id'))->whereNull('released_at')
                ->whereHas('booking',fn($q)=>$q->open()->whereHas('showtime',fn($s)=>$s->where('selesai_at','>',now())))->get()->pluck('seat.kode')->unique();
            if($sold->isNotEmpty())throw ValidationException::withMessages(['rusak'=>'Kursi '.$sold->join(', ').' sudah dipesan untuk jadwal mendatang, jadi belum bisa ditutup.']);
            Seat::where('studio_id',$studio->id)->whereIn('id',$broken->pluck('id'))->update(['is_active'=>false]);
            Seat::where('studio_id',$studio->id)->whereNotIn('id',$broken->pluck('id'))->update(['is_active'=>true]);
            return $broken->count();
        },3);
        return back()->with('success',$n?"{$n} kursi ditandai rusak dan tidak dijual.":'Semua kursi bisa dijual.');
    }
    public function staff(){return view('admin.petugas',['petugas'=>User::where('role','PETUGAS')->orderBy('nama')->get()]);}
    public function staffStore(Request $r){
        $r->merge(['email'=>is_string($r->email)?Str::lower(trim($r->email)):$r->email]);
        $d=$r->validate(['nama'=>'required|string|max:100','email'=>'required|email|max:255|unique:users,email','password'=>['required','string',Password::min(8)]]);
        User::create($d+['role'=>'PETUGAS','saldo'=>0]);
        return back()->with('success','Akun petugas dibuat.');
    }
    public function staffDestroy(User $user){
        abort_unless($user->role==='PETUGAS',404);
        $user->delete();
        return back()->with('success','Akses petugas dihapus.');
    }
}
