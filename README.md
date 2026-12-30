# Lokik.Id

Website pemesanan tiket bioskop dengan Laravel 12 dan MySQL, dibuat oleh kelompok **Lontong Kikil** untuk tugas Pemrograman Berbasis Objek (PBO).

**[Coba demonya di browser](https://nnichoo.github.io/lokik-cinema/)**, tanpa memasang apa pun. Demo itu versi ringkas yang berjalan tanpa server: datanya hanya tersimpan di browsermu. Kode versi lengkapnya ada di repo ini.

![Beranda Lokik.Id](docs/gambar/beranda.png)

| Pilih kursi | Tiket QR | Laporan admin |
|---|---|---|
| ![Peta kursi](docs/gambar/kursi.png) | ![Tiket dengan kode QR](docs/gambar/tiket.png) | ![Laporan penjualan](docs/gambar/laporan.png) |

## Fitur

**Pelanggan**
- Melihat 28 film per hari dan per genre, lengkap dengan jadwal dan sisa kursi.
- Memilih 1 sampai 6 kursi. Kursi ditahan 10 menit selama pembayaran.
- Membayar dengan saldo virtual dan mendapat tiket QR yang bisa dicetak.
- Membatalkan tiket sampai 60 menit sebelum film, dengan pengembalian saldo penuh.
- Mengisi saldo, melihat riwayat transaksi, serta mengubah profil dan kata sandi.

**Admin**
- Mengelola film, poster, studio, kursi rusak, jadwal, dan akun petugas.
- Mencari pesanan dan melihat laporan penjualan, termasuk unduhan CSV.
- Mengisi jadwal otomatis. Jadwal yang bentrok di studio yang sama ditolak.

**Petugas pintu**
- Memeriksa tiket lewat kamera, foto QR, atau kode booking. Satu tiket hanya bisa dipakai sekali.

## Struktur proyek

| Folder | Isi |
|---|---|
| `app/Models` | Kelas domain: `User`, `Film`, `Studio`, `Seat`, `Showtime`, `Booking`, `BookingDetail`, `BalanceTransaction` |
| `app/Services` | Aturan bisnis: `BookingService` untuk pesanan dan pembayaran, `ScheduleFiller` untuk jadwal |
| `app/Http` | Controller dan middleware hak akses per peran |
| `resources/views`, `public/assets` | Tampilan Blade, CSS, dan JavaScript |
| `database` | Migration, data awal, dan `schema.sql` |
| `tests/Feature` | 101 tes otomatis |
| `docs` | Diagram dan bukti pengujian |

## Dokumen

- [Diagram kelas dan konsep PBO](docs/DIAGRAM_KELAS.md)
- [ERD](docs/ERD_V3.mmd) dan [skema SQL](database/schema.sql)
- [Bukti 47 aturan bisnis](docs/BUKTI_47_ATURAN.md): kode dan tes untuk setiap aturan
- [Checklist pengujian](docs/ACCEPTANCE_CHECKLIST.md) dan [status proyek](docs/BUILD_STATUS.md)

## Cara menjalankan

Yang dibutuhkan: PHP 8.2 ke atas, Composer, dan MySQL 8. Laravel Herd (Mac) atau Laragon (Windows) sudah menyediakan PHP dan Composer.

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

### 3. Isi data dan nyalakan

```bash
php artisan migrate
php artisan db:seed
php artisan storage:link
php artisan serve
```

Buka http://localhost:8000. Pengisian data butuh internet untuk mengunduh poster. Tanpa internet, film tetap masuk dan posternya ditampilkan dari tautan aslinya.

Agar kursi yang tidak dibayar dilepas tepat waktu, jalankan juga ini di terminal lain:

```bash
php artisan schedule:work
```

### Akun

| Peran | Cara mendapatkannya |
|---|---|
| Pelanggan | Daftar di situs. Akun baru mendapat saldo virtual Rp500.000. |
| Admin | `admin@lokik.test`, dengan kata sandi yang kamu tulis di `LOKIK_ADMIN_PASSWORD` |
| Petugas | Dibuat admin lewat halaman Admin, tab Petugas |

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

## Cara kursi dan saldo dijaga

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
