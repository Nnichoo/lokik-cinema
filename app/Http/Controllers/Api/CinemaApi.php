<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\CinemaController;
use App\Models\{Film,Showtime};
use App\Support\ApiData;
use Illuminate\Http\Request;
/** The same queries as the website; only the answer is JSON instead of a page. */
class CinemaApi extends CinemaController {
    public function index(Request $r){
        $d=parent::index($r)->getData();
        return response()->json(['hari'=>$d['days']->map(fn($label,$date)=>['tanggal'=>$date,'label'=>$label])->values(),'genre'=>$d['genres'],
            'film'=>$d['films']->map(fn($f)=>ApiData::film($f)+['jadwal'=>$f->schedules->map(ApiData::showtime(...))])]);
    }
    public function show(Request $r,Film $film){
        $d=parent::show($r,$film)->getData();
        return response()->json(ApiData::film($film)+['jadwal'=>$d['schedules']->map(ApiData::showtime(...))]);
    }
    public function seats(Request $r,Showtime $showtime){
        $d=parent::seats($r,$showtime)->getData();$taken=array_flip($d['occupied']);
        return response()->json(['jadwal'=>ApiData::showtime($showtime),'film'=>ApiData::film($showtime->film),'tertunda'=>$d['hold']?->id,
            'kursi'=>$showtime->studio->seats->map(fn($k)=>['id'=>$k->id,'kode'=>$k->kode,'baris'=>$k->baris_label,'nomor'=>$k->nomor,'tersedia'=>$k->is_active&&!isset($taken[$k->id])])]);
    }
}
