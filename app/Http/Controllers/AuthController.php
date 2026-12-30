<?php
namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth,DB,Hash};
use Illuminate\Validation\Rules\Password;
class AuthController {
    public function loginForm(){return view('auth.login');}
    public function registerForm(){return view('auth.register');}
    /** Shared with the API, so both frontends create accounts by the same rules. */
    protected function newCustomer(Request $r):User {
        $data=$r->validate(['nama'=>'required|string|max:100','email'=>'required|email|max:255|unique:users,email','password'=>['required','confirmed',Password::min(8)]]);
        return DB::transaction(function()use($data){
            $u=User::create(['nama'=>$data['nama'],'email'=>strtolower($data['email']),'password'=>Hash::make($data['password']),'role'=>'PELANGGAN','saldo'=>500000]);
            \App\Models\BalanceTransaction::create(['user_id'=>$u->id,'jenis'=>'TOPUP','jumlah'=>500000,'saldo_setelah'=>500000,'request_key'=>'WELCOME-'.$u->id]);
            return $u;
        });
    }
    public function register(Request $r){
        Auth::login($this->newCustomer($r));$r->session()->regenerate();
        return redirect()->route('films.index')->with('success','Akun dibuat. Bonus saldo Rp500.000 berhasil ditambahkan!');
    }
    public function login(Request $r){
        $data=$r->validate(['email'=>'required|email','password'=>'required|string']);
        if(!Auth::attempt(['email'=>strtolower($data['email']),'password'=>$data['password']]))return back()->withErrors(['email'=>'Email atau password salah.'])->onlyInput('email');
        $r->session()->regenerate();
        return redirect()->intended(match(Auth::user()->role){'ADMIN'=>route('admin.dashboard'),'PETUGAS'=>route('checkin.index'),default=>route('films.index')});
    }
    public function logout(Request $r){Auth::logout();$r->session()->invalidate();$r->session()->regenerateToken();return redirect()->route('films.index');}
}
