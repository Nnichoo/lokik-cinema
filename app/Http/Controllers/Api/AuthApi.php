<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\AuthController;
use App\Models\{BalanceTransaction,User};
use App\Support\{ApiData,ApiToken};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
class AuthApi extends AuthController {
    private function signedIn(User $u){return response()->json(['token'=>ApiToken::issue($u),'pengguna'=>ApiData::user($u)]);}
    public function login(Request $r){
        $d=$r->validate(['email'=>'required|email','password'=>'required|string']);
        $u=User::where('email',strtolower($d['email']))->first();
        if(!$u||!Hash::check($d['password'],$u->password))throw ValidationException::withMessages(['email'=>'Email atau password salah.']);
        return $this->signedIn($u);
    }
    public function register(Request $r){return $this->signedIn($this->newCustomer($r));}
    public function logout(Request $r){ApiToken::revoke($r->bearerToken());return response()->json(['pesan'=>'Kamu sudah keluar.']);}
    public function me(Request $r){return response()->json(ApiData::user($r->user()));}
    public function wallet(Request $r){
        $rows=BalanceTransaction::with('booking.showtime.film')->where('user_id',$r->user()->id)->latest()->latest('id')->limit(50)->get();
        return response()->json(['saldo'=>(int)$r->user()->saldo,'riwayat'=>$rows->map(ApiData::transaction(...))]);
    }
}
