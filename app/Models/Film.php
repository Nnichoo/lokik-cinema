<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Film extends Model {
    protected $fillable=['judul','tahun','genre','durasi_menit','rating','sinopsis','poster_url','poster_path','is_active'];
    protected function casts(): array {return ['is_active'=>'boolean','tahun'=>'integer'];}
    /** Ratings are free text such as "SU", "13+" or "17+". */
    public function isAdult():bool{return preg_match('/\d+/',(string)$this->rating,$m)===1&&(int)$m[0]>=17;}
    public function schedules(){return $this->hasMany(Showtime::class,'film_id');}
}
