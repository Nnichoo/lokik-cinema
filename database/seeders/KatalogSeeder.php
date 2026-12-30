<?php
namespace Database\Seeders;
use App\Models\{Film,Seat,Showtime,Studio};
use App\Services\ScheduleFiller;
use Illuminate\Database\Seeder;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\{DB,Http,Storage};
use Illuminate\Support\Str;
/**
 * 12 film yang tayang di bioskop Indonesia pada Desember 2026, 16 film pilihan, studio tambahan, dan jadwal 14 hari ke depan.
 * Data 12 film pertama: lsf.go.id (Lembaga Sensor Film), kecuali poster Avengers: Doomsday dari movies.disney.com.
 * Rating usia 16 film pilihan: catatan LSF di Wikidata. Yang tidak ada datanya di sana dan masih perkiraan:
 * The Dark Knight, Inception, Parasite, Coco, dan Laskar Pelangi.
 * Poster 16 film itu: situs resmi studionya, lsf.go.id, Apple, atau Wikipedia (lihat tautannya di bawah).
 * Jadwal, harga, dan kursinya simulasi. Aman dijalankan ulang untuk mengisi hari-hari berikutnya:
 *   php artisan db:seed --class=KatalogSeeder
 */
class KatalogSeeder extends Seeder {
    private const HARI=14;
    private const LSF='https://lsf.go.id/storage/app/resources/resize/600_900_0_0_crop/img_';
    // Yang terakhir dibuat tampil paling depan di beranda.
    private const WARNER='https://irs.www.warnerbros.com/gallery-v2-jpeg/';
    private const SONY='https://www.sonypictures.com/sites/default/files/title-key-art/';
    private const WIKI='https://upload.wikimedia.org/wikipedia/';
    // [judul, tahun, genre, durasi, rating usia, sinopsis, poster]. Beranda mengurutkan dari tahun terbaru, lalu yang terakhir dibuat.
    private const FILMS=[
        // Tayang di bioskop Indonesia pada Desember 2026.
        ['Hajatan Setan',2026,'Horor / Misteri',99,'17+','Dara pulang ke desanya setelah bertahun-tahun pergi. Saat ibunya hilang pada malam hajatan pasar, ia menyelidiki tradisi yang ternyata menyimpan rahasia lama.',self::LSF.'72d58cbd087ae3052547418847dc9f1a.jpg'],
        ['Ratu Petaka',2026,'Horor / Misteri',91,'13+','Lima sahabat menyingkirkan saingan mereka di sebuah kontes kecantikan. Setelah itu, satu per satu mulai dihantui kejadian aneh.',self::LSF.'15163993fae211aeebfa6f261304d388.jpg'],
        ['Violent Night 2',2026,'Aksi / Komedi',110,'17+','Santa kehilangan sihirnya dan terdampar di pusat perbelanjaan yang dikuasai komplotan penjahat. Ia harus bertarung sambil menemukan lagi makna Natal.',self::LSF.'c986532230a4702b0a886951529d94ed.jpeg'],
        ['Sara',2026,'Drama / Keluarga',91,'17+','Sara pulang untuk merawat ibunya yang mengidap Alzheimer. Sang ibu tidak mengenalinya dan masih menunggu anak lelaki bernama Panca.',self::LSF.'08c9d1340f0daa58d993c63b0501d3e1.jpeg'],
        ['Desember Jani',2026,'Drama / Keluarga',101,'SU','Jani menyalahkan ibunya setelah sang kakak kabur dari rumah. Menjelang Natal, ia pelan-pelan melihat apa yang selama ini dipikul ibunya.',self::LSF.'466dd080c24aa5e22cff78f3ba9b2d01.jpg'],
        ['3726 MDPL',2026,'Drama / Romansa',94,'13+','Rangga, mahasiswa kehutanan yang gemar mendaki, sudah empat tahun memendam rasa kepada Andini. Lalu mantan kekasih Andini datang meminta kesempatan kedua.',self::LSF.'d89a8b6884da10587bf69f6d253d07c4.jpeg'],
        ['Asterix: The Kingdom of Nubia',2026,'Animasi / Petualangan',86,'SU','Ramuan ajaib yang keliru mengubah seisi desa Galia menjadi anak-anak. Asterix dan Obelix berangkat ke Nubia untuk mencari penawarnya.',self::LSF.'ef94720aac9e15ac90f345a88d0f6835.jpg'],
        ['Datang Akan Pergi',2026,'Thriller / Misteri',99,'13+','Bara dan tiga sahabatnya merayakan kelulusan dengan berkemah di hutan terlarang. Di sana mereka menyaksikan ritual yang seharusnya tidak dilihat siapa pun.',self::LSF.'d52c8c72d6aa7439de20740399fa5467.jpg'],
        ['Filosofi Teras',2026,'Drama / Keluarga',112,'13+','Sepeninggal ayahnya, Nea menanggung utang keluarga yang harus lunas dalam dua bulan. Ia belajar membedakan hal yang bisa dan tidak bisa ia kendalikan.',self::LSF.'17f42d72b3bbc0307fb792cb5f1d1014.png'],
        ['5cm: Revolusi Hati',2026,'Drama / Petualangan',121,'13+','Sebelum lulus SMP, Zafran dan tiga sahabatnya berlibur ke kampung halaman bersama dua teman sekelas. Perjalanan itu menjadi awal persahabatan dan cinta pertama.',self::LSF.'e514b1741e5ae90c499b99d089870ab3.jpeg'],
        ['Dune: Part Three',2026,'Fiksi Ilmiah / Petualangan',150,'13+','Bertahun-tahun setelah merebut takhta, Paul Atreides memerintah sebagai kaisar yang ditakuti. Sekutu lama kembali, dan pengkhianatan tumbuh di sekelilingnya.',self::LSF.'dbc53ee528e51c8ab3679df8ee5bf1a4.jpg'],
        ['Avengers: Doomsday',2026,'Aksi / Fiksi Ilmiah',150,'13+','Doctor Doom memicu runtuhnya multisemesta. Avengers, Fantastic Four, dan X-Men harus bersatu untuk menyelamatkan dunia masing-masing.','https://lumiere-a.akamaihd.net/v1/images/p_disneymovies_avengers_doomsday_final_poster_6418ce17.jpeg'],
        // Film pilihan yang diputar kembali.
        ['Laskar Pelangi',2008,'Drama / Keluarga',125,'SU','Sepuluh anak Belitung bersekolah di gedung yang hampir roboh. Dibimbing guru muda Bu Muslimah, mereka membuktikan bahwa kemiskinan tidak membatasi cita-cita.',self::WIKI.'id/1/17/Laskar_Pelangi_film.jpg'],
        ['Agak Laen',2024,'Komedi / Horor',119,'13+','Empat sekawan mengelola rumah hantu pasar malam yang sepi pengunjung. Usaha mereka mendadak ramai setelah sebuah kecelakaan yang harus mereka tutupi.',self::WIKI.'en/9/91/Agak_Laen_film_poster.jpg'],
        ['KKN di Desa Penari',2022,'Horor / Misteri',130,'17+','Enam mahasiswa menjalani kuliah kerja nyata di desa terpencil. Mereka melanggar larangan setempat, dan sosok penari misterius mulai meminta balasan.',self::WIKI.'en/b/b7/KKN_di_Desa_Penari.jpg'],
        ['Pengabdi Setan 2: Communion',2022,'Horor / Misteri',119,'13+','Rini dan keluarganya pindah ke rumah susun di pinggir Jakarta. Saat badai memutus listrik dan jalan keluar, teror lama kembali menemukan mereka.',self::WIKI.'en/0/0b/Satan%27s_Slaves_2_-_Communion.jpg'],
        ['Coco',2017,'Animasi / Fantasi',105,'SU','Miguel ingin menjadi musisi, padahal keluarganya melarang musik. Pada Hari Orang Mati ia tersesat ke alam leluhur dan menemukan rahasia keluarganya.','https://lumiere-a.akamaihd.net/v1/images/pt_coco_31b33206.jpeg'],
        ['Inside Out 2',2024,'Animasi / Komedi',96,'SU','Riley kini remaja. Joy, Sadness, dan emosi lain harus berbagi ruang kendali dengan pendatang baru yang dipimpin Anxiety.','https://lumiere-a.akamaihd.net/v1/images/p_insideout2_now_available_disneyplus_d24c051c.jpeg'],
        ['Parasite',2019,'Thriller / Drama',132,'17+','Satu per satu anggota keluarga Kim yang menganggur menyusup bekerja di rumah keluarga kaya. Sebuah rahasia di rumah itu mengacaukan rencana mereka.','https://www.datocms-assets.com/148598/1737467758-5ea85fd293570db15b9c0e7b_parasite_27x40_usposter_print_bbv3.jpg?w=800'],
        ['The Dark Knight',2008,'Aksi / Kriminal',152,'13+','Joker menebar kekacauan di Gotham dan menguji batas moral Batman. Untuk menghentikannya, sang pelindung kota harus membayar harga yang mahal.',self::WARNER.'the_dark_knight_posterlarge_1-397766002.jpg'],
        ['John Wick: Chapter 4',2023,'Aksi / Kriminal',169,'17+','John Wick menemukan jalan untuk bebas dari High Table. Sebelum itu, ia harus menghadapi musuh baru dan sahabat lama yang dipaksa memburunya.',self::WIKI.'en/d/d0/John_Wick_-_Chapter_4_promotional_poster.jpg'],
        ['Oppenheimer',2023,'Biografi / Drama',180,'13+','Fisikawan J. Robert Oppenheimer memimpin pembuatan bom atom pertama. Setelah perang usai, ia bergulat dengan akibat ciptaannya dan tuduhan negaranya sendiri.',self::WIKI.'en/4/4a/Oppenheimer_%28film%29.jpg'],
        ['Inception',2010,'Fiksi Ilmiah / Thriller',148,'13+','Dom Cobb mencuri rahasia dari dalam mimpi orang. Untuk bisa pulang, ia menerima tugas terbalik: menanamkan sebuah gagasan ke benak targetnya.',self::WARNER.'inception_posterlarge_1-1113180550.jpg'],
        ['Interstellar',2014,'Fiksi Ilmiah / Petualangan',169,'13+','Ketika bumi tak lagi bisa ditanami, mantan pilot Cooper menembus lubang cacing untuk mencari rumah baru. Taruhannya adalah waktu bersama anak-anaknya.',self::LSF.'4b03ad156db5d41d98e0aeb1237de7b9.jpg'],
        ['Dune: Part Two',2024,'Fiksi Ilmiah / Aksi',166,'13+','Paul Atreides bergabung dengan kaum Fremen untuk membalas kehancuran keluarganya. Ia harus memilih antara cinta dan takdir yang menakutkan.','https://is1-ssl.mzstatic.com/image/thumb/Video221/v4/71/a8/31/71a8312e-a20a-29b2-af70-5cab08908657/aca7621e-74e7-419a-96cd-5aaff99fb0cc_DUNE_PART2_V_DD_KA_TT_2000x3000_300dpi_EN-srgb.lsr/600x900bb.jpg'],
        ['Avengers: Endgame',2019,'Aksi / Superhero',181,'13+','Setengah penghuni semesta lenyap di tangan Thanos. Avengers yang tersisa menyusun rencana terakhir untuk mengembalikan semuanya.','https://lumiere-a.akamaihd.net/v1/images/p_avengersendgame_19751_e14a0104.jpeg'],
        ['Spider-Man: No Way Home',2021,'Aksi / Fantasi',148,'SU','Identitas Peter Parker terbongkar dan ia meminta bantuan Doctor Strange. Mantranya kacau, lalu musuh dari semesta lain berdatangan.',self::SONY.'spidermannowayhome_onesheet_1400x2100.jpg'],
        ['Spider-Man: Across the Spider-Verse',2023,'Animasi / Aksi',140,'SU','Miles Morales melintasi multisemesta dan bertemu ratusan Spider-People. Ia berselisih dengan mereka soal siapa yang boleh diselamatkan.',self::SONY.'spidermanacrossthespiderverse_onesheet_1400x2100_2026.jpg'],
    ];
    /** Film fiktif dari versi lama. Dinonaktifkan sekali saat film asli pertama kali masuk; datanya tidak dihapus. */
    private const FIKTIF=['Langit Terakhir','Titik Nol','Pukul Dua Belas','Kota Senja','Laut Tanpa Nama','Warung Tengah Malam','Garuda Besi',
        'Layang-Layang Raka','Simfoni Hujan','Lantai Tiga Belas','Pencuri Bulan','Jalur Rempah'];
    private const STUDIOS=[['Studio 2','REGULAR',8,12],['Studio 3','PREMIERE',5,10],['Studio 4','IMAX',10,16]];
    public function run():void {
        $baru=false;
        DB::transaction(function()use(&$baru){
            $baru=false;$pertama=Film::whereIn('judul',array_column(self::FILMS,0))->doesntExist();
            foreach(self::FILMS as [$judul,$tahun,$genre,$durasi,$rating,$sinopsis,$poster]) {
                $film=Film::firstOrCreate(['judul'=>$judul],['tahun'=>$tahun,'genre'=>$genre,'durasi_menit'=>$durasi,'rating'=>$rating,'sinopsis'=>$sinopsis,'poster_url'=>$poster,'is_active'=>true]);
                if($film->wasRecentlyCreated)$baru=true;elseif(!$film->tahun)$film->update(['tahun'=>$tahun]);
            }
            if($pertama)$this->retireFictional();
            foreach(self::STUDIOS as [$nama,$tipe,$baris,$kolom]) {
                $studio=Studio::firstOrCreate(['bioskop'=>'Lokik Cinema Surabaya','nama'=>$nama],['tipe'=>$tipe,'baris'=>$baris,'kolom'=>$kolom,'is_active'=>true]);
                if(!$studio->wasRecentlyCreated)continue;
                $kursi=[];
                for($b=0;$b<$baris;$b++)for($n=1;$n<=$kolom;$n++)
                    $kursi[]=['studio_id'=>$studio->id,'kode'=>chr(65+$b).$n,'baris_label'=>chr(65+$b),'nomor'=>$n,'is_active'=>true,'created_at'=>now(),'updated_at'=>now()];
                Seat::insert($kursi);
            }
        });
        $this->savePosters();
        $jadwal=$baru?app(ScheduleFiller::class)->rebuild(self::HARI,$this->unsoldSchedules()):app(ScheduleFiller::class)->fill(self::HARI);
        $this->command?->info('Katalog siap: '.Film::where('is_active',true)->count()." film aktif, {$jadwal} jadwal disusun.");
    }
    /**
     * Jadwal simulasi yang boleh disusun ulang saat ada film baru, supaya film itu langsung tayang pada hari-hari terdekat:
     * jadwal aktif film katalog ini, dan jadwal film fiktif yang sudah dimatikan. Jadwal film buatan admin tidak ikut,
     * dan ScheduleFiller menyisihkan jadwal yang pernah dipesan.
     */
    private function unsoldSchedules():array {
        return Showtime::where('mulai_at','>',now())->where(fn($q)=>$q
            ->where(fn($a)=>$a->where('is_active',true)->whereHas('film',fn($f)=>$f->whereIn('judul',array_column(self::FILMS,0))))
            ->orWhere(fn($a)=>$a->where('is_active',false)->whereHas('film',fn($f)=>$f->where('is_active',false)->whereIn('judul',self::FIKTIF))))
            ->pluck('id')->all();
    }
    /** Jadwal yang sudah punya pesanan dibiarkan, supaya tiket pembeli tetap berlaku. */
    private function retireFictional():void {
        $ids=Film::whereIn('judul',self::FIKTIF)->pluck('id');
        Film::whereIn('id',$ids)->update(['is_active'=>false]);
        Showtime::whereIn('film_id',$ids)->where('mulai_at','>',now())->whereDoesntHave('bookings',fn($q)=>$q->open())->update(['is_active'=>false]);
    }
    /** Poster cetak bisa berukuran lebih dari 1 MB; lebar 800 piksel sudah cukup untuk layar tajam. */
    private function shrink(string $isi,string $jenis):array {
        if(!function_exists('imagescale')||getimagesizefromstring($isi)[0]<=800)return [$isi,$jenis];
        $kecil=imagescale(imagecreatefromstring($isi),800);
        ob_start();imagejpeg($kecil,null,85);
        return [ob_get_clean(),'jpg'];
    }
    /** Menyimpan poster di luar Git supaya tetap tampil tanpa internet. Kalau gagal, halaman memakai tautannya. */
    private function savePosters():void {
        foreach(self::FILMS as $data) {
            $film=Film::where('judul',$data[0])->whereNull('poster_path')->where('poster_url',$data[6])->first();
            if(!$film)continue;
            try {
                $isi=Http::withUserAgent('film-catalogue/1.0')->timeout(15)
                    // Wikipedia membatasi unduhan beruntun, jadi tunggu sebentar lalu coba lagi.
                    ->retry(4,3000,fn($e)=>$e instanceof RequestException&&in_array($e->response->status(),[429,503],true))->get($data[6])->throw()->body();
                $jenis=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][@getimagesizefromstring($isi)['mime']??'']??null;
                if(!$jenis)throw new \RuntimeException('bukan gambar');
                [$isi,$jenis]=$this->shrink($isi,$jenis);
                $path='posters/'.Str::slug($film->judul).'.'.$jenis;
                if(Storage::disk('public')->put($path,$isi))$film->update(['poster_path'=>$path]);
            } catch(\Throwable $e) {$this->command?->warn("Poster {$film->judul} belum tersimpan, jadi tampil lewat tautannya. ({$e->getMessage()})");}
        }
    }
}
