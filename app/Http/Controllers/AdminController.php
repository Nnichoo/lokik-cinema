<?php
namespace App\Http\Controllers;
use App\Models\{Film,Studio,Seat,Showtime,Booking,User};
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Storage};
use Illuminate\Validation\ValidationException;
class AdminController {
    // Schedule changes lock film -> studio -> schedule, so overlap checks cannot race.
    private function overlaps(int $studioId,$start,$end,?int $exceptId=null):bool {
        return Showtime::where('studio_id',$studioId)->where('is_active',true)
            ->when($exceptId,fn($q)=>$q->where('id','!=',$exceptId))
            ->where('mulai_at','<',$end)->where('selesai_at','>',$start)->lockForUpdate()->first()!==null;
    }
    public function dashboard(){return view('admin.dashboard',['films'=>Film::latest()->get(),'studios'=>Studio::latest()->get(),
        // Upcoming first (nearest on top), then past schedules.
        'schedules'=>Showtime::with(['film','studio'])->withCount(['bookings as pesanan'=>fn($q)=>$q->open()])->orderByRaw('mulai_at<?',[now()])->orderByRaw('ABS(TIMESTAMPDIFF(MINUTE,mulai_at,?))',[now()])->orderBy('id')->paginate(20,['*'],'jadwal'),
        'stats'=>['films'=>Film::count(),'schedules'=>Showtime::count(),'bookings'=>Booking::where('status','PAID')->count(),'users'=>User::where('role','PELANGGAN')->count()]]);}
    /** Upload limit stays under PHP's default 2 MB; the form shrinks large images before sending them. */
    private function filmData(Request $r):array {
        return $r->validate(['judul'=>'required|string|max:255','tahun'=>'nullable|integer|min:1888|max:'.(now()->year+5),'genre'=>'required|string|max:100','durasi_menit'=>'required|integer|min:1|max:600','rating'=>'required|string|max:20',
            'sinopsis'=>'required|string|max:5000','poster_url'=>'nullable|url:http,https|max:255','poster'=>'nullable|image|mimes:jpg,jpeg,png,webp|max:1800|dimensions:min_width=200,min_height=300']);
    }
    /** Saves the film and its uploaded poster together: a failed save leaves no stray file, a good one no old file. */
    private function saveFilm(Request $r,Film $film,\Closure $save):void {
        $data=collect($this->filmData($r))->except('poster')->all();$old=$film->poster_path;$new=$r->file('poster')?->store('posters','public');
        if($new)$data['poster_path']=$new;elseif($r->boolean('hapus_poster'))$data['poster_path']=null;
        try {$save($data);}catch(\Throwable $e){if($new)Storage::disk('public')->delete($new);throw $e;}
        if($old&&array_key_exists('poster_path',$data)&&$data['poster_path']!==$old)Storage::disk('public')->delete($old);
    }
    public function filmStore(Request $r){$this->saveFilm($r,new Film,fn($d)=>Film::create($d));return back()->with('success','Film berhasil ditambahkan.');}
    public function filmUpdate(Request $r,Film $film){
        $this->saveFilm($r,$film,fn($d)=>DB::transaction(function()use($film,$d){
            $film=Film::whereKey($film->id)->lockForUpdate()->firstOrFail();
            $film->update($d);
            if(!$film->wasChanged('durasi_menit'))return;
            // Upcoming schedules must end according to the new duration (BR-018).
            $upcoming=Showtime::where('film_id',$film->id)->where('mulai_at','>',now())->orderBy('id')->get();
            Studio::whereIn('id',$upcoming->pluck('studio_id')->unique())->orderBy('id')->lockForUpdate()->get();
            foreach($upcoming as $s)$s->update(['selesai_at'=>$s->mulai_at->copy()->addMinutes($film->durasi_menit)]);
            foreach($upcoming as $s)if($s->fresh()->is_active&&$this->overlaps($s->studio_id,$s->mulai_at,$s->selesai_at,$s->id))
                throw ValidationException::withMessages(['durasi_menit'=>'Durasi baru membuat jadwal '.$s->mulai_at->format('d M Y H:i').' bentrok dengan tayangan lain.']);
        }));return back()->with('success','Film diperbarui.');
    }
    public function filmToggle(Film $film){$film->update(['is_active'=>!$film->is_active]);return back()->with('success',$film->is_active?'Film diaktifkan.':'Film dinonaktifkan.'.$this->stillRunning('film_id',$film->id));}
    public function studioStore(Request $r){
        $d=$r->validate(['bioskop'=>'required|string|max:255','nama'=>'required|string|max:255','tipe'=>'required|in:REGULAR,PREMIERE,IMAX','baris'=>'required|integer|min:1|max:20','kolom'=>'required|integer|min:1|max:30']);
        DB::transaction(function()use($d){$s=Studio::create($d);for($row=0;$row<$d['baris'];$row++)for($i=1;$i<=$d['kolom'];$i++){
            $label=chr(65+$row);Seat::create(['studio_id'=>$s->id,'kode'=>$label.$i,'baris_label'=>$label,'nomor'=>$i]);
        }});return back()->with('success','Studio dan seluruh kursi berhasil dibuat.');
    }
    public function studioToggle(Studio $studio){$studio->update(['is_active'=>!$studio->is_active]);return back()->with('success',$studio->is_active?'Studio diaktifkan.':'Studio dinonaktifkan.'.$this->stillRunning('studio_id',$studio->id));}
    public function scheduleStore(Request $r){
        $d=$r->validate(['film_id'=>'required|exists:films,id','studio_id'=>'required|exists:studios,id','mulai_at'=>'required|date|after:now','harga_dasar'=>'required|integer|min:1000|max:10000000']);
        DB::transaction(function()use($d){
            $film=Film::whereKey($d['film_id'])->lockForUpdate()->firstOrFail();
            $studio=Studio::whereKey($d['studio_id'])->lockForUpdate()->firstOrFail();
            if(!$film->is_active||!$studio->is_active)throw ValidationException::withMessages(['studio_id'=>'Film dan studio harus aktif.']);
            $start=\Carbon\Carbon::parse($d['mulai_at']);$end=$start->copy()->addMinutes($film->durasi_menit);
            if($this->overlaps($studio->id,$start,$end))
                throw ValidationException::withMessages(['mulai_at'=>'Waktu bertabrakan dengan jadwal lain di studio ini.']);
            Showtime::create(['film_id'=>$film->id,'studio_id'=>$studio->id,'mulai_at'=>$start,'selesai_at'=>$end,'harga_dasar'=>$d['harga_dasar'],'is_active'=>true]);
        });return back()->with('success','Jadwal berhasil dibuat.');
    }
    public function scheduleUpdate(Request $r, Showtime $showtime){
        $d=$r->validate(['mulai_at'=>'required|date|after:now','harga_dasar'=>'required|integer|min:1000|max:10000000']);
        DB::transaction(function()use($showtime,$d){
            $film=Film::whereKey($showtime->film_id)->lockForUpdate()->firstOrFail();
            $studio=Studio::whereKey($showtime->studio_id)->lockForUpdate()->firstOrFail();
            $schedule=Showtime::whereKey($showtime->id)->lockForUpdate()->firstOrFail();
            if(Booking::where('jadwal_id',$schedule->id)->exists())
                throw ValidationException::withMessages(['mulai_at'=>'Jadwal dengan riwayat reservasi tidak boleh diubah. Nonaktifkan jika diperlukan.']);
            $start=\Carbon\Carbon::parse($d['mulai_at']);
            $end=$start->copy()->addMinutes($film->durasi_menit);
            if($this->overlaps($studio->id,$start,$end,$schedule->id))
                throw ValidationException::withMessages(['mulai_at'=>'Jadwal bentrok dengan tayangan lain.']);
            $schedule->update(['mulai_at'=>$start,'selesai_at'=>$end,'harga_dasar'=>$d['harga_dasar']]);
        });return back()->with('success','Jadwal berhasil diperbarui.');
    }
    /** The form sends the wanted state, so a double click cannot switch a schedule back on. */
    public function scheduleToggle(Request $r,Showtime $showtime,BookingService $service){
        $aktif=$r->has('aktif')?$r->boolean('aktif'):!$showtime->is_active;
        if(!$aktif){
            $batal=$service->deactivateShowtime($showtime,$r->boolean('batalkan_pesanan'));
            return back()->with('success',$batal?"Jadwal dinonaktifkan. {$batal} pesanan dibatalkan dan saldo pembeli dikembalikan.":'Jadwal dinonaktifkan.');
        }
        DB::transaction(function()use($showtime){
            Film::whereKey($showtime->film_id)->lockForUpdate()->firstOrFail();
            Studio::whereKey($showtime->studio_id)->lockForUpdate()->firstOrFail();
            $s=Showtime::whereKey($showtime->id)->lockForUpdate()->firstOrFail();
            if($s->is_active)return;
            if($this->overlaps($s->studio_id,$s->mulai_at,$s->selesai_at,$s->id))
                throw ValidationException::withMessages(['jadwal'=>'Jadwal tidak bisa diaktifkan karena bentrok dengan tayangan lain di studio ini.']);
            $s->update(['is_active'=>true]);
        });return back()->with('success','Jadwal diaktifkan.');
    }
    /** Switching off a film or studio only stops new sales (BR-045); tell the admin what is still running. */
    private function stillRunning(string $kolom,int $id):string {
        $n=Showtime::where($kolom,$id)->where('is_active',true)->where('mulai_at','>',now())->whereHas('bookings',fn($q)=>$q->open())->count();
        return $n?" {$n} jadwal yang tiketnya sudah terjual tetap berjalan. Nonaktifkan jadwalnya untuk membatalkan dan mengembalikan saldo.":'';
    }
}
