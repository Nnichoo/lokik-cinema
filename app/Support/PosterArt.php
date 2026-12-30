<?php
namespace App\Support;
use App\Models\Film;
use Illuminate\Support\Str;
/** Poster and background tone for a film. Films without a poster get a coloured title card. */
class PosterArt {
    private const ART=['langit-terakhir'=>'#16404b','titik-nol'=>'#1b2a78','pukul-dua-belas'=>'#2a1136','kota-senja'=>'#7a1c40',
        'laut-tanpa-nama'=>'#07474c','warung-tengah-malam'=>'#1a2350','garuda-besi'=>'#8e2010','layang-layang-raka'=>'#17536d',
        'simfoni-hujan'=>'#40338f','lantai-tiga-belas'=>'#0c302f','pencuri-bulan'=>'#23356f','jalur-rempah'=>'#6d2416'];
    /** Background tones picked from the real posters. */
    private const FILM_TONES=['avengers-doomsday'=>'#14331f','dune-part-three'=>'#5c3413','5cm-revolusi-hati'=>'#0b2350','filosofi-teras'=>'#17424d',
        'datang-akan-pergi'=>'#2c3238','3726-mdpl'=>'#1f3f57','desember-jani'=>'#6b2140','sara'=>'#3d2d1c','violent-night-2'=>'#5e1418',
        'hajatan-setan'=>'#1c2f27','ratu-petaka'=>'#5e1010','asterix-the-kingdom-of-nubia'=>'#7a3a08',
        'interstellar'=>'#3a4048','dune-part-two'=>'#7a2c06','oppenheimer'=>'#5e1f0a','the-dark-knight'=>'#1f3242','inception'=>'#14333f',
        'avengers-endgame'=>'#33205e','spider-man-no-way-home'=>'#6b1a12','parasite'=>'#1f4a33','john-wick-chapter-4'=>'#33201a','inside-out-2'=>'#4a2a7a',
        'coco'=>'#7a3410','spider-man-across-the-spider-verse'=>'#4f1f6b','pengabdi-setan-2-communion'=>'#262622','kkn-di-desa-penari'=>'#3a1416',
        'agak-laen'=>'#2c4a14','laskar-pelangi'=>'#7a2450'];
    private const TONES=['#1d4d3f','#5a2a6b','#7a3018','#274a86','#6b1f3a','#4a4a12'];
    public static function url(Film $film):?string {
        if($film->poster_path)return asset('storage/'.$film->poster_path);
        if($film->poster_url)return $film->poster_url;
        $slug=Str::slug($film->judul);
        return isset(self::ART[$slug])?asset("assets/posters/{$slug}.svg"):null;
    }
    /** Real posters carry their own title and credits, so they are shown whole instead of cropped. */
    public static function isFullPoster(Film $film):bool {return $film->poster_path||$film->poster_url;}
    /** Dark enough for white text on top. */
    public static function tone(Film $film):string {
        $slug=Str::slug($film->judul);
        return self::ART[$slug]??self::FILM_TONES[$slug]??self::TONES[$film->id%count(self::TONES)];
    }
}
