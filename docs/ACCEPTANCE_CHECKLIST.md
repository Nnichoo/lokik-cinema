# Acceptance checklist — Lokik.Id V2.0

Status: **executed on 30 December 2026** with PHP 8.5, Laravel 12 and MySQL 9.3 on a Mac. 23 of 25 scenarios pass, UI-01 passes in part, and DEPLOY-01 has not been done.

Evidence is the name of the automated test, in `tests/Feature`. The rule-by-rule evidence is in [BUKTI_47_ATURAN.md](BUKTI_47_ATURAN.md).

| Code | Acceptance scenario | Expected | Result | Evidence |
|---|---|---|---|---|
| AUTH-01 | Register valid unique email | account created; hashed password; saldo Rp500,000 | PASS | `AccountAndAdminTest::test_registration_gives_welcome_balance_once_and_hashes_password` |
| AUTH-02 | Duplicate email / weak password | validation rejects | PASS | `BusinessRulesTest::test_registration_needs_name_email_and_password`, `AccountAndAdminTest::test_registration_gives_welcome_balance_once_and_hashes_password` |
| AUTH-03 | Non-admin accesses `/admin` | 403 | PASS | `AccountAndAdminTest::test_access_is_limited_by_role_and_ownership` |
| AUTH-04 | User A requests booking of B | 403 | PASS | `AccountAndAdminTest::test_access_is_limited_by_role_and_ownership` |
| FILM-01 | Inactive film or schedule | cannot reserve new seats | PASS | `AccountAndAdminTest::test_deactivated_film_keeps_paid_ticket`, `BookingTest::test_invalid_seats_and_showtimes_are_rejected` |
| FILM-02 | Same studio overlapping showtime | rejected | PASS | `AccountAndAdminTest::test_overlapping_schedule_is_rejected_but_back_to_back_is_allowed` |
| SEAT-01 | Book 7 seats | rejected | PASS | `BookingTest::test_seat_count_must_be_one_to_six` |
| SEAT-02 | Two users reserve same seat concurrently | exactly one succeeds | PASS | `ConcurrencyTest::test_only_one_customer_gets_a_contested_seat` (6 processes) |
| SEAT-03 | Pending seat after 10 minutes | claim released; EXPIRED | PASS | `BookingTest::test_expire_command_releases_only_overdue_holds` |
| SEAT-04 | Booking pending / paid seat status | correctly reflected on seat map | PASS | `CatalogTest::test_board_counts_only_active_claims_as_taken`, checked by eye on the seat map |
| PAY-01 | Regular/premiere/IMAX | 1x, 1.5x, 2x of base | PASS | `BookingTest::test_total_follows_studio_multiplier` |
| PAY-02 | Insufficient wallet balance | charge rejected, no ledger transaction | PASS | `BookingTest::test_insufficient_balance_changes_nothing` |
| PAY-03 | Repeated POST / two overlapping requests | exactly one charge | PASS | `BookingTest::test_payment_is_charged_once`, `ConcurrencyTest::test_simultaneous_payments_charge_once` |
| PAY-04 | Transaction failure mid-payment | no partial balance changes | PASS | `BusinessRulesTest::test_payment_failure_halfway_changes_nothing` |
| PAY-05 | Expired reservation payment | rejected | PASS | `BookingTest::test_late_payment_is_rejected_and_expired_status_is_saved` |
| REF-01 | Cancel exactly 60 min before show | allowed | PASS | `BookingTest::test_refund_allowed_at_exactly_sixty_minutes_and_only_once` |
| REF-02 | Cancel 59 min before show | rejected | PASS | `BookingTest::test_refund_rejected_after_cutoff` (one second past the cutoff) |
| REF-03 | Cancel paid booking once | full refund, seats released | PASS | `BookingTest::test_refund_allowed_at_exactly_sixty_minutes_and_only_once` |
| REF-04 | Cancel same booking again | no second refund | PASS | `ConcurrencyTest::test_simultaneous_cancellations_refund_once` |
| WALLET-01 | Top-up allowed preset | credit once and ledger recorded | PASS | `AccountAndAdminTest::test_topup_is_credited_once_per_request_key` |
| WALLET-02 | Top-up random amount / duplicate request key | rejected or safely deduplicated | PASS | `BusinessRulesTest::test_top_up_stays_between_fifty_and_five_hundred_thousand`, `AccountAndAdminTest::test_topup_is_credited_once_per_request_key` |
| ADMIN-01 | Deactivate film with prior booking | historical data preserved | PASS | `AccountAndAdminTest::test_deactivated_film_keeps_paid_ticket` |
| ADMIN-02 | Existing tickets still show after deactivate | history intact | PASS | `OrderFlowTest::test_admin_sees_sold_orders_and_film_deactivation_keeps_tickets` |
| UI-01 | Mobile layout / seat selection / printing ticket | visually and functionally correct | PARTLY | Checked at 320, 390, 820 and 1440 px in Chrome, and at 390 and 1280 px in the macOS WebKit engine that Safari uses. Not checked on a physical phone or on paper. |
| DEPLOY-01 | production HTTPS, APP_DEBUG=false, secure secrets | verified before launch | NOT DONE | Needs a server. |

## Traceability

47 Business Rules V2.0 (user-approved) → eight ERD tables → Laravel Eloquent models → routes/controllers/services → manual and automated tests. The test `BusinessRulesTest::test_evidence_table_matches_the_real_tests` fails if the evidence table misses a rule or cites a test that does not exist.

## Added features

| Feature | Result | Evidence |
|---|---|---|
| QR ticket and entry check: valid, already used, cancelled, unpaid, too early, finished | PASS | `CheckinTest`, `ConcurrencyTest::test_a_ticket_scanned_at_several_doors_admits_once` |
| Scan a QR photo | PASS | Read from a screenshot in Chrome and in WebKit |
| Scan with the live camera | NOT TESTED | Needs a real camera. Browsers allow it only over HTTPS or on `localhost`. |
| Poster upload | PASS | `AdminToolsTest`. A 7.3 MB image was shrunk to 247 KB in Chrome before sending. |
| Sales report and CSV | PASS | `AdminToolsTest` |
| Order search, broken seats, automatic schedules, staff accounts | PASS | `AdminToolsTest` |
| Profile, password change, forgotten password, age confirmation, ticket history | PASS | `CustomerAccountTest` |
| Reset email delivered to a real inbox | NOT TESTED | Mail goes to `storage/logs/laravel.log` until SMTP is set. |
