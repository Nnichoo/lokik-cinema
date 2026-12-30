<?php
namespace App\Http\Controllers;
use App\Models\{Film,Showtime};
use App\Support\GenreShelf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
class CinemaController {
    private function text(Request $r,string $key):string {$v=$r->query($key);return is_string($v)?trim(mb_substr($v,0,100)):'';}
    /** The next days that have something to book, as date => label. */
    private function days(){
        return Showtime::where('is_active',true)->where('mulai_at','>',now())->whereHas('film',fn($q)=>$q->where('is_active',true))->whereHas('studio',fn($q)=>$q->where('is_active',true))
            ->selectRaw('DATE(mulai_at) as hari')->distinct()->orderBy('hari')->limit(7)->pluck('hari')->mapWithKeys(fn($d)=>[$d=>Showtime::labelFor(Carbon::parse($d))]);
    }
    public function index(Request $r){
        $cari=$this->text($r,'cari');$genre=$this->text($r,'genre');
        $days=$this->days();$hari=$this->text($r,'hari');if(!$days->has($hari))$hari='';
        $like=fn(string $v)=>'%'.addcslashes($v,'%_\\').'%';
        $onDay=fn($q)=>$q->whereBetween('mulai_at',[$hari.' 00:00:00',$hari.' 23:59:59']);
        $films=Film::where('is_active',true)
            ->when($cari!=='',fn($q)=>$q->where(fn($w)=>$w->where('judul','like',$like($cari))->orWhere('genre','like',$like($cari))
                ->when(ctype_digit($cari),fn($y)=>$y->orWhere('tahun',$cari))))
            ->when($genre!=='',fn($q)=>$q->where('genre','like',$like($genre)))
            ->when($hari!=='',fn($q)=>$q->whereHas('schedules',fn($s)=>$onDay($s->bookable())))
            ->with(['schedules'=>fn($q)=>$q->bookable()->when($hari!=='',$onDay)])->orderByDesc('tahun')->orderByDesc('id')->get();
        // Genres are stored as "Drama / Petualangan".
        $genres=Film::where('is_active',true)->pluck('genre')->flatMap(fn($g)=>array_map('trim',explode('/',$g)))->filter()->unique()->sort()->values();
        $shelves=$cari===''&&$genre===''?GenreShelf::group($films):collect();
        $featured=collect();$board=collect();
        if($cari===''&&$genre===''&&$hari===''){
            $featured=$films->filter(fn($f)=>$f->schedules->isNotEmpty())->take(5)->values();
            // The board shows the first eight shows of each day.
            $board=$films->flatMap(fn($f)=>$f->schedules->each(fn($s)=>$s->setRelation('film',$f)))->sortBy([['mulai_at','asc'],['id','asc']])
                ->groupBy(fn($s)=>$s->mulai_at->toDateString())->only($days->keys())->map(fn($list)=>$list->take(8));
        }
        return view('films.index',compact('films','shelves','featured','board','genres','days','cari','genre','hari'));
    }
    public function show(Request $r,Film $film){
        abort_unless($film->is_active,404);
        $schedules=Showtime::bookable()->where('film_id',$film->id)->get();
        $others=Film::where('is_active',true)->where('id','!=',$film->id)->whereHas('schedules',fn($q)=>$q->bookable())
            ->inRandomOrder()->limit(4)->get();
        $dipilih=$this->text($r,'hari');
        return view('films.show',compact('film','schedules','others','dipilih'));
    }
    public function seats(Request $r,Showtime $showtime){
        $showtime->load(['studio.seats','film']);
        abort_unless($showtime->is_active&&$showtime->studio->is_active&&$showtime->film->is_active&&$showtime->mulai_at->isFuture(),404);
        $occupied=$showtime->takenSeats()->pluck('kursi_id')->all();
        $hold=$r->user()?->activeHold();
        return view('films.seats',compact('showtime','occupied','hold'));
    }
}
