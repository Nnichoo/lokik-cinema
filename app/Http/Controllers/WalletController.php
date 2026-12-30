<?php
namespace App\Http\Controllers;
use App\Models\{User,BalanceTransaction};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class WalletController {
    public function index(Request $r){$history=BalanceTransaction::with('booking.showtime.film')->where('user_id',$r->user()->id)->latest()->latest('id')->paginate(20);return view('wallet.index',compact('history'));}
    public function topup(Request $r){
        $data=$r->validate(['nominal'=>'required|integer|in:50000,100000,200000,300000,500000','request_key'=>'required|uuid']);
        DB::transaction(function()use($data,$r){
            $user=User::whereKey($r->user()->id)->lockForUpdate()->firstOrFail();
            if(BalanceTransaction::where('request_key',$data['request_key'])->exists())return;
            $user->increment('saldo',$data['nominal']);
            BalanceTransaction::create(['user_id'=>$user->id,'jenis'=>'TOPUP','jumlah'=>$data['nominal'],
                'saldo_setelah'=>$user->fresh()->saldo,'request_key'=>$data['request_key']]);
        },3);
        return redirect()->route('wallet.index')->with('success','Top-up saldo virtual berhasil.');
    }
}
