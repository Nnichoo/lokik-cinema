<?php
namespace App\Services;
use App\Models\{Booking,Film,Showtime,Studio};
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
/** Fills empty studio days with active films, from 10:30 to 21:30 with a 20 minute break between shows. */
class ScheduleFiller {
    public function fill(int $days=7):int {return $this->run($days,[]);}
    /**
     * Rebuilds the coming days around the current films. The given schedules are rewritten in place instead of piling up
     * next to new ones; those that have started or were ever booked are left alone. Rows left over stay switched off.
     */
    public function rebuild(int $days,array $scheduleIds):int {return $this->run($days,$scheduleIds);}
    private function run(int $days,array $scheduleIds):int {
        return DB::transaction(function()use($days,$scheduleIds){
            $films=Film::where('is_active',true)->orderBy('id')->get();
            $studios=Studio::where('is_active',true)->orderBy('id')->lockForUpdate()->get();
            if($films->isEmpty())return 0;
            [$spare,$freed]=$this->release($scheduleIds);
            $new=0;
            for($day=0;$day<$days;$day++)foreach($studios as $i=>$studio) {
                $date=today()->addDays($day);
                $new+=$this->fillDay($films,$studio,$i,$studios->count(),$date,$spare,$freed->has($studio->id.'|'.$date->toDateString()));
            }
            return $new;
        },3);
    }
    /** Locks the schedules first, then reads the bookings with a lock too, so an order made a moment ago is seen. */
    private function release(array $ids):array {
        $rows=Showtime::whereIn('id',$ids)->where('mulai_at','>',now())->orderBy('id')->lockForUpdate()->get();
        $booked=Booking::whereIn('jadwal_id',$rows->modelKeys())->sharedLock()->pluck('jadwal_id')->flip();
        $rows=$rows->reject(fn($s)=>$booked->has($s->id))->sortBy('mulai_at')->values();
        Showtime::whereIn('id',$rows->modelKeys())->update(['is_active'=>false]);
        // Studio days that lost a running schedule are open again; days that only held switched-off rows are not.
        $freed=$rows->where('is_active',true)->map(fn($s)=>$s->studio_id.'|'.$s->mulai_at->toDateString())->flip();
        return [$rows->each(fn($s)=>$s->setRawAttributes(['is_active'=>0]+$s->getAttributes(),true)),$freed];
    }
    private function fillDay(Collection $films,Studio $studio,int $i,int $studioCount,$date,Collection $spare,bool $freed):int {
        $existing=Showtime::with('film')->where('studio_id',$studio->id)->whereNotIn('id',$spare->modelKeys())
            ->where('selesai_at','>',$date)->where('mulai_at','<',$date->copy()->addHours(27))->orderBy('mulai_at')->get();
        // Deactivated schedules count too, so a day the admin has cleared stays cleared.
        // They do not count when their film is switched off: that slot is free for another film.
        if(!$freed&&$existing->filter(fn($s)=>$s->mulai_at->isSameDay($date)&&($s->is_active||$s->film->is_active))->count()>=3)return 0;
        $active=$existing->where('is_active',true);
        $start=$this->round($date->copy()->setTime(10,30)->addMinutes(($i%4)*15)->max(now()->addHour()));
        // Counted from a fixed date: the day of the year would show the same films on 31 December and 1 January.
        $shift=(int)round(abs($date->diffInDays('2026-01-01')))*9;
        for($n=0;$start->lte($date->copy()->setTime(21,30));) {
            $film=$films[($n*$studioCount+$i+$shift)%$films->count()];
            $end=$start->copy()->addMinutes($film->durasi_menit);
            $clash=$active->first(fn($s)=>$s->mulai_at->lt($end)&&$s->selesai_at->gt($start));
            if($clash){$start=$this->round($clash->selesai_at->copy()->addMinutes(20));continue;}
            ($spare->shift()??new Showtime)->fill(['film_id'=>$film->id,'studio_id'=>$studio->id,'mulai_at'=>$start,'selesai_at'=>$end,'harga_dasar'=>$date->isWeekend()?50000:40000,'is_active'=>true])->save();
            $start=$this->round($end->copy()->addMinutes(20));$n++;
        }
        return $n;
    }
    private function round($time) {$t=$time->copy()->startOfMinute();return $t->addMinutes((5-$t->minute%5)%5);}
}
