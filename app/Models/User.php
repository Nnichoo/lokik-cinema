<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
class User extends Authenticatable {
    use Notifiable;
    protected $fillable=['nama','email','password','role','saldo'];
    protected $hidden=['password','remember_token'];
    protected function casts(): array {return ['password'=>'hashed','saldo'=>'integer'];}
    public function bookings(){return $this->hasMany(Booking::class,'user_id');}
    public function activeHold():?Booking{return $this->bookings()->where('status','PENDING')->where('expires_at','>',now())->latest('id')->first();}
    public function transactions(){return $this->hasMany(BalanceTransaction::class,'user_id');}
}
