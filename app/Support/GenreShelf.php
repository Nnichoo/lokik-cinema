<?php
namespace App\Support;
use App\Models\Film;
use Illuminate\Support\Collection;
/** Groups the catalogue into shelves. A film stands on one shelf, chosen by the first genre in "Aksi / Komedi". */
class GenreShelf {
    private const SHELVES=[
        'Aksi & fiksi ilmiah'=>['aksi','fiksi ilmiah','superhero','petualangan','fantasi','kriminal','perang'],
        'Animasi & keluarga'=>['animasi','keluarga','anak','musikal'],
        'Horor & thriller'=>['horor','thriller','misteri'],
        'Drama & komedi'=>['drama','komedi','romansa','biografi','sejarah','dokumenter'],
    ];
    private const OTHER='Genre lain';
    public static function of(Film $film):string {
        $first=mb_strtolower(trim(explode('/',$film->genre)[0]));
        foreach(self::SHELVES as $shelf=>$genres)if(in_array($first,$genres,true))return $shelf;
        return self::OTHER;
    }
    /** Shelf name => films, in a fixed order and without empty shelves. */
    public static function group(Collection $films):Collection {
        $groups=$films->groupBy(fn(Film $f)=>self::of($f));
        return collect([...array_keys(self::SHELVES),self::OTHER])->filter(fn($s)=>$groups->has($s))->mapWithKeys(fn($s)=>[$s=>$groups[$s]]);
    }
}
