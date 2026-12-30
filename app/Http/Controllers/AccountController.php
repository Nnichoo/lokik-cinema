<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth,Password as Broker};
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
class AccountController {
    public function edit(){return view('akun.index');}
    public function update(Request $r){
        $r->merge(['email'=>is_string($r->email)?Str::lower(trim($r->email)):$r->email]);
        $d=$r->validate(['nama'=>'required|string|max:100','email'=>['required','email','max:255',Rule::unique('users','email')->ignore($r->user()->id)]]);
        $r->user()->update($d);
        return back()->with('success','Profil disimpan.');
    }
    /** Other devices are signed out by the AuthenticateSession middleware once the hash changes. */
    public function password(Request $r){
        $d=$r->validate(['password_lama'=>'required|current_password','password'=>['required','confirmed',Password::min(8)]]);
        $r->user()->update(['password'=>$d['password']]);
        return back()->with('success','Kata sandi diganti. Perangkat lain otomatis keluar.');
    }
    public function forgotForm(){return view('auth.forgot');}
    public function forgot(Request $r){
        $r->validate(['email'=>'required|email']);
        Broker::sendResetLink(['email'=>Str::lower($r->email)]);
        // Same answer either way, so nobody can test which emails are registered.
        return back()->with('success','Kalau email itu terdaftar, tautan untuk membuat kata sandi baru sudah dikirim. Tautan berlaku 60 menit.');
    }
    public function resetForm(Request $r,string $token){return view('auth.reset',['token'=>$token,'email'=>is_string($r->query('email'))?$r->query('email'):'']);}
    public function reset(Request $r){
        $d=$r->validate(['token'=>'required|string','email'=>'required|email','password'=>['required','confirmed',Password::min(8)]]);
        $d['email']=Str::lower($d['email']);
        $status=Broker::reset($d+['password_confirmation'=>$r->password_confirmation],fn($user,$password)=>$user->update(['password'=>$password]));
        if($status!==Broker::PASSWORD_RESET)throw ValidationException::withMessages(['email'=>'Tautan tidak berlaku lagi. Minta tautan baru.']);
        return redirect()->route('login')->with('success','Kata sandi baru tersimpan. Silakan masuk.');
    }
}
