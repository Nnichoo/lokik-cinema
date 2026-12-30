# Diagram kelas

Diagram ini menunjukkan kelas domain Lokik.Id dan layanan yang mengubah datanya. Kolom tabel lengkap ada di [ERD_V3.mmd](ERD_V3.mmd).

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

## Konsep PBO di dalam kode

| Konsep | Contoh di proyek ini |
|---|---|
| Kelas dan objek | Setiap tabel domain punya satu kelas di `app/Models`. Satu baris data menjadi satu objek, misalnya sebuah `Booking`. |
| Enkapsulasi | `BookingService` hanya membuka aksi seperti `pay()` dan `cancel()`. Langkah yang berbahaya kalau dipanggil sendiri, yaitu `refund()` dan `close()`, dibuat `private`. |
| Pewarisan | Model mewarisi `Model` dari Laravel, `User` mewarisi `Authenticatable`, dan kelas tes mewarisi `Tests\TestCase`. |
| Polimorfisme | Setiap model menimpa `casts()` dengan aturannya sendiri. `EnsureAdmin`, `EnsureStaff`, dan `EnsureCustomer` punya method `handle()` yang sama, tetapi memeriksa peran yang berbeda. |
| Abstraksi | `Tests\TestCase` adalah kelas abstrak. Controller cukup memanggil `BookingService::reserve()` tanpa mengetahui cara kursi dikunci di database. |
