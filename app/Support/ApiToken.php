<?php
namespace App\Support;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
/** Sign-in tokens for the Java app. Only a hash is kept, in the cache, so a leaked cache file cannot be used to sign in. */
class ApiToken {
    private const HOURS=12;
    private static function key(string $token):string {return 'api-token:'.hash('sha256',$token);}
    /** Changes with the password, so a password change signs every device out. */
    private static function stamp(User $u):string {return hash('sha256',$u->password);}
    public static function issue(User $u):string {
        $token=Str::random(64);
        Cache::put(self::key($token),['id'=>$u->id,'cap'=>self::stamp($u)],now()->addHours(self::HOURS));
        return $token;
    }
    public static function user(?string $token):?User {
        $data=$token?Cache::get(self::key($token)):null;
        $u=$data?User::find($data['id']):null;
        return $u&&hash_equals($data['cap'],self::stamp($u))?$u:null;
    }
    public static function revoke(?string $token):void {if($token)Cache::forget(self::key($token));}
}
