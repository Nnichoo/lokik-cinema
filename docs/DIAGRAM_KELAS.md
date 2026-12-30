# Diagram kelas

Lokik.Id terdiri atas frontend Java dan backend PHP yang berhubungan lewat API JSON. Diagram pertama menunjukkan kelas Java, diagram kedua kelas PHP.

## Frontend Java

```mermaid
classDiagram
    direction TB

    class Pengguna {
        <<abstract>>
        -int id
        -String nama
        -String email
        +getPeran()* String
        +sapaan()* String
        +getMenu()* List~Menu~
        +buat(...)$ Pengguna
    }
    class Pelanggan {
        -long saldo
        +getSaldo() long
        +setSaldo(long)
    }
    class Petugas
    class Admin
    class Studio {
        <<abstract>>
        -int id
        -String bioskop
        -String nama
        -int baris
        -int kolom
        -boolean aktif
        +getTipe()* String
        +getPengali()* double
        +hitungHarga(long) long
        +buat(...)$ Studio
    }
    class StudioRegular
    class StudioPremiere
    class StudioImax
    class Film {
        -String judul
        -String genre
        -int durasi
        -boolean dewasa
        +durasiTeks() String
    }
    class Jadwal {
        -LocalDateTime mulai
        -LocalDateTime selesai
        -long hargaDasar
        +getHargaTiket() long
    }
    class Kursi {
        -String kode
        -boolean tersedia
    }
    class Pemesanan {
        -String kode
        -long total
        -List~String~ kursi
        +bisaDibatalkan(LocalDateTime) boolean
    }
    class StatusPemesanan {
        <<enumeration>>
        PENDING
        PAID
        EXPIRED
        CANCELLED
    }
    class TransaksiSaldo {
        -String keterangan
        -long jumlah
        -long saldoSetelah
    }
    class Cetakable {
        <<interface>>
        +namaBerkas() String
        +cetak() String
    }
    class Tiket
    class Laporan
    class ApiClient {
        -String alamat
        -String token
        +get(String) Object
        +post(String, Map) Object
    }
    class LokikRepository {
        +masuk(String, String) Pengguna
        +katalog(String, String, LocalDate) Katalog
        +tahanKursi(int, List, boolean) Pemesanan
        +bayar(int, String) String
    }
    class Halaman {
        <<abstract>>
        #muat()*
        #ambil(Tugas, Consumer)
        #jalankan(JButton, Tugas, Consumer)
    }
    class Aplikasi {
        ~buka(Halaman)
        ~simpan(Cetakable)
    }

    Pengguna <|-- Pelanggan
    Pengguna <|-- Petugas
    Pengguna <|-- Admin
    Studio <|-- StudioRegular
    Studio <|-- StudioPremiere
    Studio <|-- StudioImax
    Cetakable <|.. Tiket
    Cetakable <|.. Laporan

    Film "1" o-- "*" Jadwal : jadwal
    Jadwal "*" --> "1" Studio : studio
    Pemesanan "*" --> "1" Jadwal : jadwal
    Pemesanan --> StatusPemesanan : status
    Tiket "1" --> "1" Pemesanan : pesanan

    LokikRepository "1" --> "1" ApiClient : memakai
    LokikRepository ..> Pengguna : membuat
    LokikRepository ..> Kursi : membuat
    LokikRepository ..> TransaksiSaldo : membuat
    Halaman "*" --> "1" LokikRepository : meminta data
    Aplikasi "1" o-- "1" Halaman : halaman terbuka
    Aplikasi "1" --> "0..1" Pengguna : yang masuk
    Aplikasi ..> Cetakable : menyimpan
```

Dua belas halaman, misalnya `HalamanFilm`, `HalamanKursi`, dan `HalamanLaporan`, mewarisi `Halaman`.

| Konsep | Contoh di frontend Java |
|---|---|
| Kelas dan objek | Satu baris data dari API menjadi satu objek, misalnya sebuah `Jadwal`. |
| Enkapsulasi | Atribut model `private`. `ApiClient` menyimpan token dan tidak menyediakan cara membacanya. |
| Pewarisan | `Pelanggan`, `Petugas`, dan `Admin` mewarisi `Pengguna`. Tiga tipe studio mewarisi `Studio`. |
| Polimorfisme | `Jadwal` memanggil `studio.hitungHarga()` tanpa memeriksa tipe studionya. Pengalinya berasal dari subclass. |
| Abstraksi | `Pengguna`, `Studio`, `Halaman`, dan `TataLetak` adalah kelas abstrak. `Aplikasi.simpan()` menerima `Cetakable` apa pun, baik tiket maupun laporan. |

## Backend PHP

Diagram ini menunjukkan kelas domain dan layanan yang mengubah datanya. Kolom tabel lengkap ada di [ERD_V3.mmd](ERD_V3.mmd).

```mermaid
classDiagram
    direction LR

    class Model {
        <<Laravel>>
        #casts() array
    }
    class Authenticatable {
        <<Laravel>>
    }
    class User {
        +nama
        +email
        +role
        +saldo
        +bookings()
        +transactions()
        +activeHold() Booking
    }
    class Film {
        +judul
        +tahun
        +genre
        +durasi_menit
        +rating
        +isAdult() bool
        +schedules()
    }
    class Studio {
        +nama
        +tipe
        +baris
        +kolom
        +multiplier() float
        +seats()
        +schedules()
    }
    class Seat {
        +kode
        +is_active
        +studio()
    }
    class Showtime {
        +mulai_at
        +selesai_at
        +harga_dasar
        +ticketPrice() int
        +seatsLeft() int
        +takenSeats()
    }
    class Booking {
        +kode_booking
        +status
        +total
        +expires_at
        +shownStatus() string
        +entryState() string
        +details()
    }
    class BookingDetail {
        +harga_satuan
        +released_at
    }
    class BalanceTransaction {
        +jenis
        +jumlah
        +saldo_setelah
        +label() string
    }
    class BookingService {
        +reserve(User, Showtime, array) Booking
        +pay(User, Booking, string) Booking
        +release(User, Booking) Booking
        +cancel(User, Booking) Booking
        +checkIn(User, Booking) Booking
        +deactivateShowtime(Showtime, bool) int
        +expirePending() int
        -refund(User, Booking) void
        -close(Booking, string) void
    }
    class ScheduleFiller {
        +fill(int) int
        +rebuild(int, array) int
    }

    Authenticatable <|-- User
    Model <|-- Film
    Model <|-- Studio
    Model <|-- Seat
    Model <|-- Showtime
    Model <|-- Booking
    Model <|-- BookingDetail
    Model <|-- BalanceTransaction

    User "1" --> "*" Booking : memesan
    User "1" --> "*" BalanceTransaction : memiliki
    Film "1" --> "*" Showtime : ditayangkan
    Studio "1" *-- "*" Seat : mempunyai
    Studio "1" --> "*" Showtime : dipakai
    Showtime "1" --> "*" Booking : dipesan
    Booking "1" *-- "1..6" BookingDetail : memuat
    Seat "1" --> "*" BookingDetail : dipilih
    BalanceTransaction "*" --> "0..1" Booking : terkait

    BookingService ..> Booking : membuat dan mengubah
    BookingService ..> BalanceTransaction : mencatat
    ScheduleFiller ..> Showtime : menyusun
```

### Konsep PBO di backend

| Konsep | Contoh di proyek ini |
|---|---|
| Kelas dan objek | Setiap tabel domain punya satu kelas di `app/Models`. Satu baris data menjadi satu objek, misalnya sebuah `Booking`. |
| Enkapsulasi | `BookingService` hanya membuka aksi seperti `pay()` dan `cancel()`. Langkah yang berbahaya kalau dipanggil sendiri, yaitu `refund()` dan `close()`, dibuat `private`. |
| Pewarisan | Model mewarisi `Model` dari Laravel, `User` mewarisi `Authenticatable`, dan kelas tes mewarisi `Tests\TestCase`. |
| Polimorfisme | Setiap model menimpa `casts()` dengan aturannya sendiri. `EnsureAdmin`, `EnsureStaff`, dan `EnsureCustomer` punya method `handle()` yang sama, tetapi memeriksa peran yang berbeda. |
| Abstraksi | `Tests\TestCase` adalah kelas abstrak. Controller cukup memanggil `BookingService::reserve()` tanpa mengetahui cara kursi dikunci di database. |
