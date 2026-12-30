<?php
namespace Tests\Feature;
use App\Models\{Film,Seat,Showtime,Studio};
use Database\Seeders\{DatabaseSeeder,KatalogSeeder};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{Http,Storage};
use Tests\TestCase;
class CatalogTest extends TestCase {
    use RefreshDatabase;
    protected function setUp():void {
        parent::setUp();Storage::fake('public');
        Http::preventStrayRequests();Http::fake(fn()=>Http::response(UploadedFile::fake()->image('p.jpg',40,60)->getContent()));
    }
    public function test_catalogue_seeder_only_adds_data_and_never_overlaps():void {
        $this->travelTo(now()->setTime(8,0));
        $this->seed(DatabaseSeeder::class);
        $this->assertSame(28,Film::count());$this->assertSame(0,Film::whereNull('tahun')->count());$this->assertSame(4,Studio::count());$this->assertSame(48+96+50+160,Seat::count());
        $this->assertSame(0,Film::whereDoesntHave('schedules',fn($q)=>$q->bookable())->count());
        foreach(Showtime::orderBy('studio_id')->orderBy('mulai_at')->get()->groupBy('studio_id') as $list)
            foreach($list->sliding(2) as $pair)$this->assertTrue($pair->first()->selesai_at->lte($pair->last()->mulai_at));
        $before=Showtime::orderBy('id')->pluck('mulai_at','id')->all();
        $this->seed(KatalogSeeder::class);
        $this->assertEquals($before,Showtime::orderBy('id')->pluck('mulai_at','id')->all());
        $this->travel(9)->days();$this->seed(KatalogSeeder::class);
        $this->assertGreaterThan(count($before),Showtime::count());$this->assertSame(28,Film::count());
        $this->get('/')->assertOk()->assertSeeInOrder(['Avengers: Doomsday','Dune: Part Three']);
    }
    public function test_seeded_posters_are_saved_locally():void {
        $this->travelTo(now()->setTime(8,0));$this->seed(DatabaseSeeder::class);
        foreach(Film::all() as $f){$this->assertNotNull($f->poster_path,$f->judul);Storage::disk('public')->assertExists($f->poster_path);}
        Http::assertSentCount(28);
    }
    public function test_seeder_works_offline_and_ignores_files_that_are_not_images():void {
        Http::swap(new \Illuminate\Http\Client\Factory);Http::fake(['*lsf.go.id/*'=>Http::response('<html>galat</html>'),'*'=>Http::failedConnection()]);
        $this->travelTo(now()->setTime(8,0));$this->seed(DatabaseSeeder::class);
        $this->assertSame(28,Film::whereNull('poster_path')->whereNotNull('poster_url')->count());$this->assertSame([],Storage::disk('public')->allFiles());
        $this->get('/')->assertOk()->assertSee(Film::where('judul','Dune: Part Three')->value('poster_url'),false);
    }
    public function test_fictional_films_make_room_but_sold_tickets_survive():void {
        $this->travelTo(now()->setTime(8,0));$old=$this->film();$old->update(['judul'=>'Jalur Rempah']);$own=$this->film();$studio=$this->studio();
        $sold=$this->showtime($old,$studio,today()->addDay()->setTime(12,0));$empty=[];
        foreach([15,18,21] as $h)$empty[]=$this->showtime($old,$studio,today()->addDay()->setTime($h,0));
        $u=$this->user();$b=$this->reserve($u,$sold);$this->pay($u,$b);
        $this->seed(KatalogSeeder::class);
        $this->assertFalse($old->fresh()->is_active);$this->assertTrue($own->fresh()->is_active);
        $this->assertTrue($sold->fresh()->is_active);$this->assertSame('PAID',$b->fresh()->status);
        // Its unsold schedules now show other films.
        foreach($empty as $s)$this->assertFalse($s->fresh()->is_active&&$s->fresh()->film_id===$old->id);
        $this->assertGreaterThan(1,Showtime::where('studio_id',$studio->id)->where('is_active',true)->whereDate('mulai_at',today()->addDay())->count());
        $old->fresh()->update(['is_active'=>true]);$this->seed(KatalogSeeder::class);$this->assertTrue($old->fresh()->is_active);
    }
    public function test_new_films_enter_the_coming_days_without_piling_up_schedules():void {
        $this->travelTo(now()->setTime(8,0));$this->seed(DatabaseSeeder::class);
        // Back to the older catalogue: 12 films filling the coming week, one sold ticket, one film added by the admin.
        Showtime::query()->delete();Film::where('tahun','<',2026)->delete();Film::query()->update(['tahun'=>null]);
        app(\App\Services\ScheduleFiller::class)->fill(7);
        $sold=Showtime::bookable()->where('mulai_at','>',now()->addHours(5))->first();$u=$this->user();$b=$this->reserve($u,$sold);$this->pay($u,$b);
        $own=$this->showtime($this->film(),null,today()->addDay()->setTime(15,0));
        $closed=Showtime::where('studio_id','!=',$sold->studio_id)->whereDate('mulai_at',today()->addDays(2))->first()->studio_id;
        $cleared=Showtime::where('studio_id',$closed)->whereDate('mulai_at',today()->addDays(2));(clone $cleared)->update(['is_active'=>false]);
        $soldRow=$sold->fresh()->getAttributes();$ownRow=$own->fresh()->getAttributes();$ids=Showtime::pluck('id');
        $this->seed(KatalogSeeder::class);
        $this->assertSame(28+1,Film::count());$this->assertSame(0,Film::whereNull('tahun')->where('id','!=',$own->film_id)->count());
        $this->assertSame($soldRow,$sold->fresh()->getAttributes());$this->assertSame($ownRow,$own->fresh()->getAttributes());$this->assertSame('PAID',$b->fresh()->status);
        $this->assertSame(0,(clone $cleared)->where('is_active',true)->count());
        $this->assertSame($ids->count(),Showtime::whereIn('id',$ids)->count());
        // Every new film is on within three days, and all rows of the first week were reused.
        $soon=Showtime::bookable()->where('mulai_at','<',today()->addDays(3))->pluck('film_id')->unique();
        $this->assertSame([],Film::where('tahun','<',2026)->whereNotIn('id',$soon)->pluck('judul')->all());
        $this->assertSame(0,Showtime::where('is_active',false)->where('mulai_at','>',now())->whereNotIn('id',(clone $cleared)->pluck('id'))->count());
        foreach(Showtime::where('is_active',true)->orderBy('mulai_at')->get()->groupBy('studio_id') as $rows)
            foreach($rows->sliding(2) as $p)$this->assertTrue($p->first()->selesai_at->lte($p->last()->mulai_at));
        $after=Showtime::orderBy('id')->get()->toArray();$this->seed(KatalogSeeder::class);$this->assertSame($after,Showtime::orderBy('id')->get()->toArray());
    }
    public function test_rebuilding_in_the_evening_keeps_tonight_open():void {
        $this->travelTo(today()->setTime(8,0));$this->seed(DatabaseSeeder::class);$this->travelTo(today()->setTime(15,0));
        $ids=Showtime::where('mulai_at','>',now())->pluck('id')->all();
        app(\App\Services\ScheduleFiller::class)->rebuild(14,$ids);
        $this->assertGreaterThan(3,Showtime::where('is_active',true)->where('mulai_at','>',now())->whereDate('mulai_at',today())->count());
        foreach(Showtime::where('is_active',true)->orderBy('mulai_at')->get()->groupBy('studio_id') as $rows)
            foreach($rows->sliding(2) as $p)$this->assertTrue($p->first()->selesai_at->lte($p->last()->mulai_at));
    }
    public function test_films_differ_from_day_to_day_even_across_new_year():void {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-30 08:00'));$this->seed(DatabaseSeeder::class);
        $on=fn($d)=>Showtime::whereDate('mulai_at',$d)->pluck('film_id')->unique()->sort()->values()->all();
        foreach(['2026-12-30','2026-12-31','2027-01-01','2027-01-02'] as $i=>$d) {
            $next=\Illuminate\Support\Carbon::parse($d)->addDay()->toDateString();
            $this->assertGreaterThanOrEqual(4,count(array_diff($on($next),$on($d))),"{$d} ke {$next}");
        }
    }
    public function test_visitors_browse_by_day_and_by_genre_shelf():void {
        $this->travelTo(today()->setTime(8,0));$studio=$this->studio();
        $mk=function($judul,$genre,$tahun)use($studio){$f=$this->film();$f->update(compact('judul','genre','tahun'));return $f;};
        $a=$mk('Ombak Selatan','Horor / Misteri',2022);$b=$mk('Pasar Malam','Komedi',2024);$c=$mk('Robot Kecil','Animasi / Aksi',2017);$d=$mk('Tanpa Jadwal','Dokumenter',null);$e=$mk('Aneh','Silat',1980);
        $this->showtime($a,$studio,today()->setTime(12,0));$this->showtime($b,$studio,today()->addDay()->setTime(12,0));$this->showtime($a,$studio,today()->addDay()->setTime(19,0));
        $this->showtime($c,$studio,today()->addDays(2)->setTime(12,0),false);
        $page=$this->get('/')->assertOk()->assertSee('2017');
        $this->assertSame(['Animasi & keluarga'=>['Robot Kecil'],'Horor & thriller'=>['Ombak Selatan'],'Drama & komedi'=>['Pasar Malam','Tanpa Jadwal'],'Genre lain'=>['Aneh']],
            $page->viewData('shelves')->map(fn($l)=>$l->pluck('judul')->all())->all());
        $this->assertSame([today()->toDateString()=>'Hari ini',today()->addDay()->toDateString()=>'Besok'],$page->viewData('days')->all());
        $this->assertSame([1,2],$page->viewData('board')->map->count()->values()->all());
        $titles=fn(array $q)=>$this->get(route('films.index',$q))->assertOk()->viewData('films')->pluck('judul')->all();
        $this->assertSame(['Ombak Selatan'],$titles(['hari'=>today()->toDateString()]));
        $this->assertSame(['Pasar Malam','Ombak Selatan'],$titles(['hari'=>today()->addDay()->toDateString()]));
        $this->assertSame(['Pasar Malam'],$titles(['hari'=>today()->addDay()->toDateString(),'genre'=>'Komedi']));
        $this->get('/?hari='.today()->addDay()->toDateString())->assertSee('Film besok')->assertSee('19:00')->assertSee('hari='.today()->addDay()->toDateString(),false);
        $this->assertSame(['Robot Kecil'],$titles(['cari'=>'2017']));
        foreach(['hari=2020-01-01','hari=x','hari[]=1',"hari=2026-13-45'",'hari='.today()->addDays(2)->toDateString()] as $q)$this->assertCount(5,$this->get('/?'.$q)->assertOk()->viewData('films'));
        $this->get(route('films.show',['film'=>$a,'hari'=>today()->addDay()->toDateString()]))->assertOk()->assertSee('aria-controls="hari-'.today()->addDay()->toDateString().'" aria-pressed="true"',false);
        $this->get(route('films.show',$a).'?hari[]=x')->assertOk();
    }
    public function test_admin_sets_the_release_year():void {
        $this->actingAs($this->user('ADMIN'));$d=['judul'=>'Baru','genre'=>'Drama','durasi_menit'=>90,'rating'=>'13+','sinopsis'=>'Uji'];
        $this->post(route('admin.films.store'),$d+['tahun'=>2014])->assertSessionHasNoErrors();$f=Film::firstWhere('judul','Baru');$this->assertSame(2014,$f->tahun);
        $this->get(route('films.show',$f))->assertSee('2014');
        $this->put(route('admin.films.update',$f),$d+['tahun'=>''])->assertSessionHasNoErrors();$this->assertNull($f->fresh()->tahun);
        foreach([1700,3000,'abc'] as $t)$this->post(route('admin.films.store'),$d+['tahun'=>$t])->assertSessionHasErrors('tahun');
    }
    public function test_genre_filter_and_malformed_queries():void {
        $a=$this->film();$a->update(['judul'=>'Ombak Selatan','genre'=>'Horor / Misteri']);$b=$this->film();$b->update(['judul'=>'Pasar Malam','genre'=>'Komedi']);
        $this->get('/?genre=Misteri')->assertOk()->assertSee('Ombak Selatan')->assertDontSee('Pasar Malam');
        $this->get('/?genre[]=x&cari[]=y')->assertOk()->assertSee('Pasar Malam');
    }
    public function test_board_counts_only_active_claims_as_taken():void {
        $s=$this->showtime();$left=fn()=>Showtime::bookable()->find($s->id)->seatsLeft();
        $paid=$this->user();$this->pay($paid,$this->reserve($paid,$s,2));$this->assertSame(6,$left());
        $seat=$this->seatIds($s,3)[2];$this->actingAs($this->user())->post(route('bookings.store',$s),['kursi'=>[$seat]]);
        $this->assertSame(5,$left());$this->get('/')->assertSee('Sisa 5 kursi');
        $this->travel(11)->minutes();$this->assertSame(6,$left());
    }
    public function test_admin_sees_nearest_schedule_first():void {
        $film=$this->film();$studio=$this->studio();
        $far=$this->showtime($film,$studio,now()->addDays(5));$past=$this->showtime($film,$studio,now()->subDay());$near=$this->showtime($film,$studio,now()->addDay());
        $page=$this->actingAs($this->user('ADMIN'))->get(route('admin.dashboard'))->assertOk();
        $this->assertSame([$near->id,$far->id,$past->id],$page->viewData('schedules')->pluck('id')->all());
    }
}
