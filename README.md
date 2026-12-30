# Lokik.Id, versi demo

Demo situs pemesanan tiket bioskop oleh kelompok Lontong Kikil untuk tugas kuliah. Di sini kamu bisa melihat 28 film, memilih hari dan kursi, membayar dengan saldo virtual, lalu mendapat tiket QR.

## Yang simulasi

Demo ini hanya HTML, CSS, dan JavaScript, jadi bisa berjalan di GitHub Pages tanpa server.

- Nama, saldo, dan tiket tersimpan di browser masing-masing. Pengunjung lain tidak melihatnya.
- Kursi yang terisi, harga, dan jadwal dibuat otomatis. Tiketnya tidak berlaku di bioskop.
- Pembayaran memakai saldo virtual. Tidak ada uang sungguhan.

Proyek aslinya memakai Laravel dan MySQL. Login, transaksi, halaman admin, laporan, dan pemeriksaan tiket ada di versi itu, bukan di demo ini.

## Menjalankan di komputer

Buka `index.html` di browser. Tidak perlu memasang apa pun.

## Isi folder

| Berkas | Isi |
|---|---|
| `assets/films.js` | Data film |
| `assets/demo.js` | Jadwal, kursi, saldo, dan tiket |
| `assets/app.css`, `assets/demo.css` | Tampilan |
| `assets/posters/` | Poster film |

## Hak cipta

Poster adalah milik studio dan pemegang hak cipta masing-masing, dan dipakai di sini hanya untuk keperluan tugas. Font Archivo berlisensi SIL OFL (`assets/fonts/OFL.txt`). Pembuat QR: [qrcode-generator](https://github.com/kazuhikoarase/qrcode-generator) oleh Kazuhiko Arase, lisensi MIT.
