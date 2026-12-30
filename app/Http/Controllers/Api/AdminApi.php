<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\{AdminController,AdminOperationsController,CheckinController,ReportController};
use App\Models\Booking;
use App\Support\ApiData;
use Illuminate\Http\Request;
/** Read-only answers for admin and door staff. Changes go straight to the website's own actions, see routes/api.php. */
class AdminApi {
    private function order(Booking $b):array {return ApiData::booking($b)+['pemesan'=>$b->user->nama,'email'=>$b->user->email];}
    public function dashboard(AdminController $c){
        $d=$c->dashboard()->getData();
        return response()->json(['ringkasan'=>$d['stats'],'film'=>$d['films']->map(ApiData::film(...)),'studio'=>$d['studios']->map(ApiData::studio(...)),'halaman'=>$d['schedules']->lastPage(),
            'jadwal'=>$d['schedules']->getCollection()->map(fn($s)=>ApiData::showtime($s)+['film'=>ApiData::film($s->film),'pesanan'=>$s->pesanan])]);
    }
    public function orders(Request $r,AdminOperationsController $c){
        $p=$c->orders($r)->getData()['pesanan'];
        return response()->json(['jumlah'=>$p->total(),'halaman'=>$p->lastPage(),'pesanan'=>$p->getCollection()->map($this->order(...))]);
    }
    public function report(Request $r,ReportController $c){
        $r->query->remove('format');$d=$c->index($r)->getData();
        return response()->json(['dari'=>$d['dari']->toDateString(),'sampai'=>$d['sampai']->toDateString(),'pendapatan'=>$d['total'],'tiket'=>$d['tiket'],'pesanan'=>$d['pesanan'],'refund'=>$d['refund'],
            'harian'=>$d['harian']->map(fn($h)=>['tanggal'=>$h['tanggal']->toDateString(),'total'=>$h['total']]),
            'film'=>$d['film']->map(fn($f)=>['judul'=>$f->judul,'tiket'=>(int)$f->tiket]),
            'studio'=>$d['studio']->map(fn($s)=>['nama'=>$s['nama'],'persen'=>round($s['persen'],1)])]);
    }
    public function ticket(Request $r,CheckinController $c){
        $b=$c->index($r)->getData()['booking'];abort_unless($b,404,'Tiket tidak ditemukan. Periksa lagi kodenya.');
        return response()->json($this->order($b)+['keadaan'=>$b->entryState()]);
    }
}
