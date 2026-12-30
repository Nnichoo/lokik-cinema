# Bukti 47 aturan bisnis

Setiap aturan di Business Rules V2.0 punya kode yang menjalankannya dan minimal satu tes otomatis yang memeriksanya. Semua tes di tabel ini **LULUS** pada 30 Desember 2026, dengan PHP 8.5, Laravel 12, dan MySQL 9.3.

Tes memakai MySQL sungguhan, bukan database tiruan. Tes di `ConcurrencyTest` menjalankan beberapa proses pada saat yang sama, seperti beberapa orang yang menekan tombol bersamaan.

## Cara mengulang

Buat database kosong bernama `lokik_web_test`, lalu jalankan:

```bash
DB_DATABASE=lokik_web_test php vendor/bin/phpunit
```

Tes menghapus isi database yang dipakainya. Karena itu tes menolak berjalan pada database yang namanya tidak berakhiran `_test`. Untuk memeriksa satu aturan saja, tambahkan `--filter` dan nama tesnya.

## Tabel bukti

### A. Akun dan hak akses

| ID | Aturan | Kode | Tes | Hasil |
|---|---|---|---|---|
| BR-001 | Registrasi memerlukan nama, email, dan kata sandi | `AuthController::register` | `BusinessRulesTest::test_registration_needs_name_email_and_password` | LULUS |
| BR-002 | Email unik dan tidak kosong | `AuthController::register`; indeks unik `users.email` | `AccountAndAdminTest::test_registration_gives_welcome_balance_once_and_hashes_password`<br>`BusinessRulesTest::test_registration_needs_name_email_and_password` | LULUS |
| BR-003 | Kata sandi di-hash dengan aman | `Hash::make` di `AuthController::register` | `AccountAndAdminTest::test_registration_gives_welcome_balance_once_and_hashes_password` | LULUS |
| BR-004 | Saldo awal Rp500.000, satu kali | `AuthController::register`; kunci `WELCOME-{id}` | `AccountAndAdminTest::test_registration_gives_welcome_balance_once_and_hashes_password` | LULUS |
| BR-005 | Harus login untuk memesan, top-up, melihat riwayat | middleware `auth` di `routes/web.php` | `BusinessRulesTest::test_guest_must_log_in_to_order_top_up_or_see_history` | LULUS |
| BR-006 | Peran dan hak akses dicek di backend | middleware `admin`, `petugas`, `pelanggan` | `AccountAndAdminTest::test_access_is_limited_by_role_and_ownership`<br>`AdminToolsTest::test_new_admin_pages_are_closed_to_customers`<br>`CheckinTest::test_staff_may_only_check_tickets` | LULUS |
| BR-007 | Pelanggan hanya mengakses transaksinya sendiri | `BookingController::show`; `BookingService::pay`; `BookingService::cancel` | `AccountAndAdminTest::test_access_is_limited_by_role_and_ownership`<br>`OrderFlowTest::test_release_never_touches_paid_or_foreign_orders` | LULUS |

### B. Saldo dan top-up

| ID | Aturan | Kode | Tes | Hasil |
|---|---|---|---|---|
| BR-008 | Top-up hanya simulasi saldo virtual | `WalletController::topup`; tidak ada payment gateway | `BusinessRulesTest::test_every_balance_change_is_in_the_ledger_and_adds_up` | LULUS |
| BR-009 | Top-up Rp50.000 sampai Rp500.000 | `WalletController::topup` | `BusinessRulesTest::test_top_up_stays_between_fifty_and_five_hundred_thousand` | LULUS |
| BR-010 | Hanya pelanggan login yang dapat top-up | middleware `auth` dan `pelanggan` | `AccountAndAdminTest::test_admin_cannot_top_up_or_book`<br>`BusinessRulesTest::test_guest_must_log_in_to_order_top_up_or_see_history` | LULUS |
| BR-011 | Top-up menambah saldo tepat satu kali dan tercatat | `WalletController::topup`; `request_key` unik | `AccountAndAdminTest::test_topup_is_credited_once_per_request_key` | LULUS |
| BR-012 | Saldo tidak boleh negatif | `BookingService::pay`; kolom `users.saldo` UNSIGNED | `BusinessRulesTest::test_database_itself_refuses_a_negative_balance`<br>`BookingTest::test_insufficient_balance_changes_nothing` | LULUS |
| BR-013 | Top-up, pembayaran, dan refund tercatat | tabel `transaksi_saldo` | `BusinessRulesTest::test_every_balance_change_is_in_the_ledger_and_adds_up` | LULUS |

### C. Film, studio, dan jadwal

| ID | Aturan | Kode | Tes | Hasil |
|---|---|---|---|---|
| BR-014 | Katalog menampilkan judul, genre, durasi, rating, sinopsis | `CinemaController::show` | `BusinessRulesTest::test_film_page_shows_details_and_all_its_schedules` | LULUS |
| BR-015 | Satu film dapat memiliki banyak jadwal | relasi `Film::schedules` | `BusinessRulesTest::test_film_page_shows_details_and_all_its_schedules` | LULUS |
| BR-016 | Jadwal terkait film, studio, waktu, dan harga dasar | `AdminController::scheduleStore`; tabel `jadwal` | `BusinessRulesTest::test_schedule_needs_film_studio_time_and_price` | LULUS |
| BR-017 | Pengali Regular 1,0; Premiere 1,5; IMAX 2,0 | `Studio::multiplier` | `BookingTest::test_total_follows_studio_multiplier` | LULUS |
| BR-018 | Jadwal tidak bertabrakan di studio yang sama | `AdminController::overlaps`; `ScheduleFiller` | `AccountAndAdminTest::test_overlapping_schedule_is_rejected_but_back_to_back_is_allowed`<br>`AccountAndAdminTest::test_duration_change_updates_upcoming_schedules_or_is_rejected_on_overlap`<br>`AdminToolsTest::test_schedule_filler_never_overlaps_and_leaves_cleared_days_alone` | LULUS |
| BR-019 | Film atau jadwal nonaktif tidak bisa dipesan, riwayat disimpan | `BookingService::reserve` | `AccountAndAdminTest::test_deactivated_film_keeps_paid_ticket`<br>`BookingTest::test_invalid_seats_and_showtimes_are_rejected` | LULUS |
| BR-020 | Pesanan baru hanya untuk jadwal aktif yang belum mulai | `BookingService::reserve` | `BookingTest::test_invalid_seats_and_showtimes_are_rejected`<br>`DisplayTest::test_home_only_offers_bookable_showtimes` | LULUS |

### D. Kursi dan reservasi

| ID | Aturan | Kode | Tes | Hasil |
|---|---|---|---|---|
| BR-021 | Maksimum 6 kursi per pesanan | `BookingController::store`; `BookingService::reserve` | `BookingTest::test_seat_count_must_be_one_to_six` | LULUS |
| BR-022 | Peta kursi mengikuti baris dan kolom studio | `AdminController::studioStore`; `films/seats.blade.php` | `BusinessRulesTest::test_studio_grid_becomes_the_seat_map` | LULUS |
| BR-023 | Kursi terbayar tidak dijual ulang | `BookingService::reserve`; indeks `details_only_one_active_seat` | `BusinessRulesTest::test_paid_seat_cannot_be_sold_again` | LULUS |
| BR-024 | Kursi yang ditahan orang lain tidak tersedia | `BookingService::reserve` | `BookingTest::test_held_seat_is_unavailable_until_ten_minutes_pass` | LULUS |
| BR-025 | Kursi ditahan 10 menit | `pemesanan.expires_at` | `BookingTest::test_held_seat_is_unavailable_until_ten_minutes_pass` | LULUS |
| BR-026 | Lewat 10 menit: EXPIRED dan kursi bebas | `BookingService::expireIfDue`; perintah `lokik:expire` | `BookingTest::test_expire_command_releases_only_overdue_holds`<br>`BookingTest::test_late_payment_is_rejected_and_expired_status_is_saved` | LULUS |
| BR-027 | Satu klaim aktif per kursi per jadwal, tahan permintaan bersamaan | kunci baris dan indeks `details_only_one_active_seat` | `ConcurrencyTest::test_only_one_customer_gets_a_contested_seat`<br>`ConcurrencyTest::test_last_second_payment_is_not_overwritten_as_expired` | LULUS |

### E. Pemesanan dan pembayaran

| ID | Aturan | Kode | Tes | Hasil |
|---|---|---|---|---|
| BR-028 | Total = harga dasar × pengali × jumlah kursi | `Showtime::ticketPrice`; `BookingService::reserve` | `BookingTest::test_total_follows_studio_multiplier` | LULUS |
| BR-029 | Total ditampilkan sebelum membayar | `bookings/show.blade.php` | `BusinessRulesTest::test_total_is_shown_before_paying` | LULUS |
| BR-030 | Pembayaran memakai saldo virtual | `BookingService::pay` | `BookingTest::test_payment_is_charged_once` | LULUS |
| BR-031 | Berhasil hanya jika saldo cukup dan kursi masih ditahan | `BookingService::pay` | `BookingTest::test_insufficient_balance_changes_nothing`<br>`BookingTest::test_late_payment_is_rejected_and_expired_status_is_saved` | LULUS |
| BR-032 | Saldo, pesanan, kursi, dan catatan diproses atomik | `DB::transaction` di `BookingService::pay` | `BusinessRulesTest::test_payment_failure_halfway_changes_nothing` | LULUS |
| BR-033 | Kode booking unik | indeks unik `pemesanan.kode_booking` | `BusinessRulesTest::test_booking_codes_are_unique_in_the_database` | LULUS |
| BR-034 | Bayar berulang tidak memotong saldo dua kali | `BookingService::pay`; `request_key` unik | `BookingTest::test_payment_is_charged_once`<br>`ConcurrencyTest::test_simultaneous_payments_charge_once` | LULUS |

### F. Tiket, pembatalan, dan refund

| ID | Aturan | Kode | Tes | Hasil |
|---|---|---|---|---|
| BR-035 | Pelanggan melihat riwayat dan tiketnya | `BookingController::index` | `CustomerAccountTest::test_tickets_are_split_into_upcoming_and_history` | LULUS |
| BR-036 | Tiket terbayar dapat dilihat dan dicetak | `bookings/show.blade.php`; `TicketQr` | `BusinessRulesTest::test_paid_ticket_can_be_viewed_and_printed`<br>`CheckinTest::test_qr_appears_only_on_paid_tickets` | LULUS |
| BR-037 | Pembatalan paling lambat 60 menit sebelum film | `BookingService::cancel` | `BookingTest::test_refund_allowed_at_exactly_sixty_minutes_and_only_once`<br>`BookingTest::test_refund_rejected_after_cutoff` | LULUS |
| BR-038 | Hanya pesanan PAID yang belum batal dapat dibatalkan | `BookingService::cancel` | `BookingTest::test_refund_allowed_at_exactly_sixty_minutes_and_only_once` | LULUS |
| BR-039 | Pembatalan mengembalikan saldo dan melepas kursi | `BookingService::cancel` | `BookingTest::test_refund_allowed_at_exactly_sixty_minutes_and_only_once` | LULUS |
| BR-040 | Refund tidak bisa dua kali | kunci unik `REFUND-{id}` | `ConcurrencyTest::test_simultaneous_cancellations_refund_once` | LULUS |
| BR-041 | Pesanan batal tetap tersimpan sebagai CANCELLED | `BookingService::close` | `BusinessRulesTest::test_cancelled_order_stays_in_history` | LULUS |

### G. Admin

| ID | Aturan | Kode | Tes | Hasil |
|---|---|---|---|---|
| BR-042 | Admin menambah dan memperbarui film | `AdminController::filmStore`, `filmUpdate` | `BusinessRulesTest::test_admin_can_add_and_edit_films_and_schedules` | LULUS |
| BR-043 | Admin menambah dan memperbarui jadwal | `AdminController::scheduleStore`, `scheduleUpdate` | `BusinessRulesTest::test_admin_can_add_and_edit_films_and_schedules` | LULUS |
| BR-044 | Admin menonaktifkan film atau jadwal tanpa menghapus riwayat | `AdminController::filmToggle`, `scheduleToggle` | `AccountAndAdminTest::test_deactivated_film_keeps_paid_ticket`<br>`OrderFlowTest::test_deactivating_a_sold_schedule_needs_confirmation_then_refunds_everyone` | LULUS |
| BR-045 | Penonaktifan film tidak menghapus tiket terjual | `AdminController::filmToggle` | `OrderFlowTest::test_admin_sees_sold_orders_and_film_deactivation_keeps_tickets` | LULUS |
| BR-046 | Admin tidak boleh membuat jadwal bentrok | `AdminController::overlaps` | `AccountAndAdminTest::test_overlapping_schedule_is_rejected_but_back_to_back_is_allowed`<br>`AccountAndAdminTest::test_reactivating_overlapping_schedule_is_rejected` | LULUS |
| BR-047 | Admin melihat pesanan, tetapi tidak mengubah saldo pelanggan | `AdminOperationsController::orders`; tidak ada rute ubah saldo | `AdminToolsTest::test_orders_can_be_found_by_code_name_or_email`<br>`BusinessRulesTest::test_no_admin_action_can_edit_a_customer_balance` | LULUS |

## Tambahan di luar 47 aturan

Fitur ini melengkapi aturan, tidak mengubah isinya.

| Tambahan | Kaitan dengan aturan | Tes |
|---|---|---|
| Peran ketiga, `PETUGAS`, yang hanya boleh memeriksa tiket | BR-006 menyebut dua peran. Hak pelanggan dan admin tetap sama. | `CheckinTest` |
| Tiket yang sudah dipakai masuk tidak bisa dibatalkan | Pintu dibuka 60 menit sebelum film, tepat saat batas pembatalan BR-037. | `CheckinTest`, `ConcurrencyTest` |
| Satu akun hanya boleh punya satu pesanan yang belum dibayar | Mencegah satu orang menahan banyak kursi (BR-024). | `OrderFlowTest`, `ConcurrencyTest` |
| Jadwal yang dibatalkan bioskop mengembalikan saldo semua pembeli, walau kurang dari 60 menit | Batas BR-037 berlaku untuk pembatalan oleh pelanggan. | `OrderFlowTest` |
| Film 17+ perlu pernyataan usia sebelum memesan | Tidak ada di 47 aturan. | `CustomerAccountTest` |
| Kursi rusak tidak dijual | Memakai kolom `kursi.is_active` dari ERD V2. | `AdminToolsTest`, `ConcurrencyTest` |

## Yang tidak dibuktikan tabel ini

Tes ini memeriksa aturan bisnis di laptop. Tes ini tidak membuktikan bahwa website siap dibuka untuk umum. HTTPS, `APP_DEBUG=false`, penjadwal di server, dan backup database belum disiapkan.
