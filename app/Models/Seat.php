<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Seat extends Model {
    protected $table='kursi';
    protected $fillable=['studio_id','kode','baris_label','nomor','is_active'];
    protected function casts():array{return ['is_active'=>'boolean'];}
    public function studio(){return $this->belongsTo(Studio::class);}
}
