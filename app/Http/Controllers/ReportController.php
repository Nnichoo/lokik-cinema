<?php
namespace App\Http\Controllers;
use App\Models\{BalanceTransaction,Booking,BookingDetail,Showtime};
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
class ReportController {
    private const MAX_DAYS=92;
    private function date(mixed $v,Carbon $default):Carbon {
        return is_string($v)&&preg_match('/^\d{4}-\d{2}-\d{2}$/',$v)&&checkdate(...array_map('intval',[substr($v,5,2),substr($v,8,2),substr($v,0,4)]))?Carbon::parse($v):$default;
    }
    public function index(Request $r){
        $sampai=$this->date($r->query('sampai'),today())->min(today());
        $dari=$this->date($r->query('dari'),$sampai->copy()->subDays(6))->min($sampai)->max($sampai->copy()->subDays(self::MAX_DAYS-1));
        $range=[$dari->copy()->startOfDay(),$sampai->copy()->endOfDay()];
        // Revenue counts orders that are still paid, on the day they were paid. Refunded orders drop out.
        $paid=fn()=>Booking::where('status','PAID')->whereBetween('paid_at',$range);
        if($r->query('format')==='csv')return $this->csv($paid(),$dari,$sampai);
        $perDay=$paid()->selectRaw('DATE(paid_at) hari, SUM(total) total, COUNT(*) pesanan')->groupBy('hari')->get()->keyBy('hari');
        $harian=collect();
        for($d=$dari->copy();$d->lte($sampai);$d->addDay())$harian->push(['tanggal'=>$d->copy(),'total'=>(int)($perDay[$d->toDateString()]->total??0),'pesanan'=>(int)($perDay[$d->toDateString()]->pesanan??0)]);
        $film=BookingDetail::join('pemesanan','pemesanan.id','=','detail_pemesanan.pemesanan_id')->join('jadwal','jadwal.id','=','pemesanan.jadwal_id')->join('films','films.id','=','jadwal.film_id')
            ->where('pemesanan.status','PAID')->whereBetween('pemesanan.paid_at',$range)
            ->selectRaw('films.judul, COUNT(*) tiket, SUM(detail_pemesanan.harga_satuan) total')->groupBy('films.id','films.judul')->orderByDesc('tiket')->orderBy('films.judul')->get();
        return view('admin.laporan',['dari'=>$dari,'sampai'=>$sampai,'harian'=>$harian,'film'=>$film,'studio'=>$this->occupancy($range),
            'total'=>$harian->sum('total'),'pesanan'=>$harian->sum('pesanan'),'tiket'=>(int)$film->sum('tiket'),
            'refund'=>(int)BalanceTransaction::where('jenis','REFUND')->whereBetween('created_at',$range)->sum('jumlah')]);
    }
    /** Seats sold against seats offered, for shows that have already started. */
    private function occupancy(array $range) {
        return Showtime::with(['studio'=>fn($q)=>$q->withCount(['seats'=>fn($k)=>$k->where('is_active',true)])])
            ->withCount(['takenSeats as terjual'=>fn($q)=>$q->whereHas('booking',fn($b)=>$b->where('status','PAID'))])
            ->where('is_active',true)->whereBetween('mulai_at',[$range[0],$range[1]->copy()->min(now())])->get()
            ->groupBy('studio_id')->map(fn($shows)=>['nama'=>$shows[0]->studio->nama.$shows[0]->studio->typeSuffix(),'tayang'=>$shows->count(),
                'terjual'=>$shows->sum('terjual'),'kursi'=>$shows->sum(fn($s)=>$s->studio->seats_count)])
            ->map(fn($s)=>$s+['persen'=>$s['kursi']?100*$s['terjual']/$s['kursi']:0])->sortByDesc('persen')->values();
    }
    private function csv($query,Carbon $dari,Carbon $sampai) {
        // A leading = + - @ would run as a formula in Excel.
        $safe=fn($v)=>is_string($v)&&preg_match('/^[=+\-@\t\r]/',$v)?"'".$v:$v;
        return response()->streamDownload(function()use($query,$safe){
            $out=fopen('php://output','w');fwrite($out,"\xEF\xBB\xBF");
            fputcsv($out,['Kode booking','Dibayar','Film','Studio','Tayang','Jumlah kursi','Total'],escape:'');
            $query->with(['showtime.film','showtime.studio'])->withCount('details')->lazyById(200)->each(fn($b)=>fputcsv($out,array_map($safe,[$b->kode_booking,$b->paid_at->format('Y-m-d H:i'),
                $b->showtime->film->judul,$b->showtime->studio->nama,$b->showtime->mulai_at->format('Y-m-d H:i'),$b->details_count,(int)$b->total]),escape:''));
            fclose($out);
        },"laporan-lokik-{$dari->toDateString()}-{$sampai->toDateString()}.csv",['Content-Type'=>'text/csv; charset=UTF-8']);
    }
}
