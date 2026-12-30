# Lokik.Id

Aplikasi pemesanan tiket bioskop, dibuat oleh kelompok **Lontong Kikil** untuk tugas Pemrograman Berbasis Objek (PBO).

| Bagian | Teknologi | Folder |
|---|---|---|
| Frontend | Java Swing | [`frontend-java`](frontend-java/README.md) |
| Backend | PHP dengan Laravel 12, API JSON | `app`, `routes/api.php` |
| Database | MySQL | `database` |

![Aplikasi desktop Lokik.Id](docs/gambar/java-film.jpg)

| Pilih kursi | Tiket QR |
|---|---|
| ![Denah kursi](docs/gambar/java-kursi.jpg) | ![Tiket dengan kode QR](docs/gambar/java-tiket.jpg) |

Backend yang sama juga melayani versi website sebagai tambahan. Versi ringkasnya bisa **[dicoba di browser](https://nnichoo.github.io/lokik-cinema/)** tanpa memasang apa pun; datanya hanya tersimpan di browsermu.

## Fitur

Yang bertanda (web) hanya ada di versi website.

**Pelanggan**
- Melihat 28 film per hari dan per genre, lengkap dengan jadwal dan sisa kursi.
- Memilih 1 sampai 6 kursi. Kursi ditahan 10 menit selama pembayaran.
- Membayar dengan saldo virtual dan mendapat tiket QR. Tiket bisa disimpan sebagai berkas teks, atau dicetak (web).
- Membatalkan tiket sampai 60 menit sebelum film, dengan pengembalian saldo penuh.
- Mengisi saldo dan melihat riwayat transaksi. Mengubah profil dan kata sandi (web).

**Admin**
- Mengelola film dan jadwal. Mengunggah poster, serta mengelola studio, kursi rusak, dan akun petugas (web).
- Mencari pesanan dan melihat laporan penjualan. Laporan bisa disimpan sebagai teks, atau CSV (web).
- Mengisi jadwal otomatis. Jadwal yang bentrok di studio yang sama ditolak.

**Petugas pintu**
- Memeriksa tiket dengan kode booking, atau lewat kamera dan foto QR (web). Satu tiket hanya bisa dipakai sekali.

## Struktur proyek

| Folder | Isi |
|---|---|
| `frontend-java` | Aplikasi desktop Java Swing |
| `routes/api.php`, `app/Http/Controllers/Api` | API JSON untuk aplikasi Java |
| `app/Models` | Kelas domain: `User`, `Film`, `Studio`, `Seat`, `Showtime`, `Booking`, `BookingDetail`, `BalanceTransaction` |
| `app/Services` | Aturan bisnis: `BookingService` untuk pesanan dan pembayaran, `ScheduleFiller` untuk jadwal |
| `app/Http` | Controller dan middleware hak akses per peran |
| `resources/views`, `public/assets` | Tampilan website: Blade, CSS, dan JavaScript |
| `database` | Migration, data awal, dan `schema.sql` |
| `tests/Feature` | 110 tes otomatis |
| `docs` | Diagram dan bukti pengujian |

## Dokumen

- [Diagram kelas dan konsep PBO](docs/DIAGRAM_KELAS.md)
- [ERD](docs/ERD_V3.mmd) dan [skema SQL](database/schema.sql)
- [Bukti 47 aturan bisnis](docs/BUKTI_47_ATURAN.md): kode dan tes untuk setiap aturan
- [Checklist pengujian](docs/ACCEPTANCE_CHECKLIST.md) dan [status proyek](docs/BUILD_STATUS.md)

## Cara menjalankan

Yang dibutuhkan: PHP 8.2 ke atas, Composer, MySQL 8, dan JDK 11 ke atas. Laravel Herd (Mac) atau Laragon (Windows) sudah menyediakan PHP dan Composer.

### 1. Unduh dan pasang

```bash
git clone https://github.com/Nnichoo/lokik-cinema.git
cd lokik-cinema
composer install
```

Salin `.env.example` menjadi `.env`, lalu buat kunci aplikasi:

```bash
cp .env.example .env
php artisan key:generate
```

### 2. Siapkan database

Jalankan di MySQL, dengan kata sandimu sendiri:

```sql
CREATE DATABASE lokik_web_dev CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'lokik'@'localhost' IDENTIFIED BY 'GANTI_KATA_SANDI_INI';
GRANT ALL PRIVILEGES ON lokik_web_dev.* TO 'lokik'@'localhost';
```

Buka `.env`, lalu isi:

- `DB_PASSWORD` dengan kata sandi tadi.
- `LOKIK_ADMIN_PASSWORD` dengan kata sandi admin pilihanmu, minimal 12 karakter. Tanpa ini, akun admin tidak dibuat.

### 3. Isi data dan nyalakan backend

```bash
php artisan migrate
php artisan db:seed
php artisan storage:link
php artisan serve
```

Pengisian data butuh internet untuk mengunduh poster. Tanpa internet, film tetap masuk dan posternya ditampilkan dari tautan aslinya.

Agar kursi yang tidak dibayar dilepas tepat waktu, jalankan juga ini di terminal lain:

```bash
php artisan schedule:work
```

### 4. Buka aplikasi Java

Di `frontend-java/lokik.properties`, pastikan alamat API sesuai. Untuk `php artisan serve`:

```
api=http://127.0.0.1:8000/api
```

Lalu buka folder `frontend-java` di NetBeans dan tekan Run, atau jalankan `jalankan.bat` (Windows) atau `./jalankan.sh` (Mac). Versi website ada di http://localhost:8000.

### Akun

| Peran | Cara mendapatkannya |
|---|---|
| Pelanggan | Daftar di aplikasi atau di website. Akun baru mendapat saldo virtual Rp500.000. |
| Admin | `admin@lokik.test`, dengan kata sandi yang kamu tulis di `LOKIK_ADMIN_PASSWORD` |
| Petugas | Dibuat admin lewat website, halaman Admin, tab Petugas |

### Kalau jadwal habis

Data awal berisi jadwal untuk 14 hari. Untuk menambah hari berikutnya:

```bash
php artisan db:seed --class=KatalogSeeder
```

## Menjalankan tes

Tes menghapus isi database yang dipakainya, jadi buat database terpisah lebih dulu:

```sql
CREATE DATABASE lokik_web_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON lokik_web_test.* TO 'lokik'@'localhost';
```

```bash
php vendor/bin/phpunit
```

Tes menolak berjalan pada database yang namanya tidak berakhiran `_test`. `ConcurrencyTest` membutuhkan ekstensi `pcntl`, yang tidak tersedia di PHP untuk Windows.

Tes aplikasi Java dijelaskan di [README frontend](frontend-java/README.md#tes).

## Cara kursi dan saldo dijaga

- Aplikasi Java masuk dengan token yang berlaku 12 jam. Server hanya menyimpan hash-nya, dan token mati saat kata sandi diganti.
- Harga dihitung di server: harga dasar dikali 1 (Regular), 1,5 (Premiere), atau 2 (IMAX).
- Dua orang tidak bisa mendapat kursi yang sama. `BookingService` mengunci barisnya, dan indeks unik di database menolak pemesan kedua.
- Pembayaran dan pengembalian saldo memakai transaksi database, jadi tidak pernah tercatat setengah jalan atau dua kali.
- Film, studio, dan jadwal dinonaktifkan, bukan dihapus, supaya riwayat pesanan tetap ada.

## Batasan

- Ini proyek kuliah dan belum disiapkan untuk umum. Sebelum dipasang di server, atur `APP_DEBUG=false`, HTTPS, scheduler, dan backup database.
- Pembayaran, harga, dan jadwalnya simulasi. Tidak ada uang sungguhan.
- Email lupa kata sandi ditulis ke `storage/logs/laravel.log` sampai pengaturan `MAIL_*` diisi.
- Kamera pemeriksa tiket hanya berfungsi lewat HTTPS atau `localhost`.
- Rating usia The Dark Knight, Inception, Parasite, Coco, dan Laskar Pelangi masih perkiraan kami. Rating film lain mengikuti data Lembaga Sensor Film, kecuali Avengers: Doomsday yang mengikuti pemberitaan.

## Kredit

Poster film adalah milik studio dan distributornya, dan dipakai di sini hanya untuk tugas. Data film berasal dari [Lembaga Sensor Film](https://lsf.go.id), [Wikidata](https://www.wikidata.org), dan situs resmi studio; tautan posternya ada di `database/seeders/KatalogSeeder.php`. Font Archivo berlisensi SIL OFL. Pembaca QR memakai [jsQR](https://github.com/cozmo/jsQR).
