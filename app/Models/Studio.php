<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Studio extends Model {
    protected $fillable=['bioskop','nama','tipe','baris','kolom','is_active'];
    protected function casts(): array {return ['is_active'=>'boolean'];}
    public function seats(){return $this->hasMany(Seat::class,'studio_id');}
    public function schedules(){return $this->hasMany(Showtime::class,'studio_id');}
    public function typeLabel():string{return $this->tipe==='IMAX'?'IMAX':ucfirst(strtolower($this->tipe));}
    /** ", IMAX" unless the studio name already says so. */
    public function typeSuffix():string{return stripos($this->nama,$this->tipe)===false?', '.$this->typeLabel():'';}
    public function multiplier(): float {return match($this->tipe){'PREMIERE'=>1.5,'IMAX'=>2.0,default=>1.0};}
}
