# Build status (30 December 2026)

## Verified

- 101 automated tests pass on real MySQL 9.3, in 10 suites. See [ACCEPTANCE_CHECKLIST.md](ACCEPTANCE_CHECKLIST.md) and [BUKTI_47_ATURAN.md](BUKTI_47_ATURAN.md).
- Simultaneous orders, payments, cancellations, ticket scans and schedule shutdowns run as separate processes in `ConcurrencyTest`.
- Migrations run forwards and backwards.
- All pages were opened in Chrome at 320, 390, 820 and 1440 px, and in the macOS WebKit engine at 390 and 1280 px. There were no JavaScript errors and no sideways scrolling.
- `composer audit` reports no known vulnerabilities.

## Not verified

- A physical phone, a printed ticket, and the live camera scanner.
- Password reset mail sent through a real mail server.
- Load from many visitors.

## Not done

- HTTPS, `APP_DEBUG=false`, a scheduler on a server, database backups, and replacing the development passwords.

**The site runs on a laptop for development and demonstration. It is not deployed and not ready for the public.**
