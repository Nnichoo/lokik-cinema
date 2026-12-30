# Tes otomatis Lokik.Id

Tes **menghapus isi database yang dipakainya**, jadi selalu gunakan database khusus `lokik_web_test`.
`tests/TestCase.php` menolak berjalan jika nama database tidak berakhiran `_test` (atau `_test_1`, `_test_2`, dst.).
SQLite tidak bisa dipakai karena migration memakai generated column MySQL.

## Persiapan (sekali saja, sebagai root MySQL)

```sql
CREATE DATABASE lokik_web_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON lokik_web_test.* TO 'lokik'@'localhost';
```

## Menjalankan

```bash
php artisan test
```

Username dan password MySQL dibaca dari `.env`; nama database diatur oleh `phpunit.xml`.

## Isi

- `BookingTest`: harga, batas kursi, hold 10 menit, pembayaran, refund.
- `AccountAndAdminTest`: registrasi, top-up, hak akses, jadwal bentrok, penonaktifan film, render halaman.
- `ApiTest`: API JSON untuk aplikasi Java: token, hak akses tiap peran, pemesanan, top-up, dan panel admin.
- `ConcurrencyTest`: rebutan kursi, bayar ganda, refund ganda, dan bayar di detik terakhir, memakai beberapa proses sungguhan (butuh ekstensi `pcntl`).
