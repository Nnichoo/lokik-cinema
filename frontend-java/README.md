# Aplikasi desktop Lokik.Id (Java Swing)

Ini frontend utama Lokik.Id. Aplikasi mengambil semua data dari backend Laravel lewat API JSON, jadi tidak terhubung langsung ke MySQL. Tidak ada library tambahan yang perlu dipasang.

## Menjalankan

1. Nyalakan backend dan MySQL. Langkahnya ada di [README utama](../README.md#cara-menjalankan).
2. Buka `lokik.properties`, lalu sesuaikan alamat API dengan cara backend dijalankan.
3. Pilih salah satu cara:
   - **NetBeans**: File > Open Project, pilih folder `frontend-java`, lalu Run. NetBeans mengunduh plugin Maven saat pertama kali dijalankan, jadi perlu internet.
   - **Windows**: klik dua kali `jalankan.bat`.
   - **macOS atau Linux**: `./jalankan.sh`

Yang dibutuhkan: JDK 11 atau lebih baru.

## Susunan kode

| Package | Isi |
|---|---|
| `lokik.model` | Kelas data dan aturannya. Kelas abstrak `Pengguna` dan `Studio`, interface `Cetakable`. |
| `lokik.net` | `ApiClient` mengirim permintaan HTTP, `LokikRepository` mengubah JSON menjadi objek model. |
| `lokik.ui` | Halaman Swing. Semua halaman mewarisi kelas abstrak `Halaman`. |

| Konsep PBO | Contoh |
|---|---|
| Pewarisan | `Pelanggan`, `Petugas`, `Admin` mewarisi `Pengguna`; 12 halaman mewarisi `Halaman` |
| Kelas abstrak | `Pengguna`, `Studio`, `Halaman`, `TataLetak` |
| Interface | `Cetakable`, diterapkan oleh `Tiket` dan `Laporan` |
| Polimorfisme | `studio.hitungHarga()` memberi hasil berbeda untuk Regular, Premiere, dan IMAX; `pengguna.getMenu()` menentukan menu tiap peran |
| Enkapsulasi | Atribut model `private` dan hampir semuanya `final` |

## Tes

```bash
./uji.sh
```

Perintah itu menguji kelas model tanpa server. Untuk menguji halaman bersama backend, jalankan backend dengan **database percobaan**, karena tes ini membuat akun, pesanan, film, dan jadwal:

```bash
./uji.sh http://127.0.0.1:8125/api email-petugas email-admin kata-sandi
```
