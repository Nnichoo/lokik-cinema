# Build status (30 December 2026)

## Verified

- 110 automated backend tests pass on real MySQL 9.3, in 11 suites. See [ACCEPTANCE_CHECKLIST.md](ACCEPTANCE_CHECKLIST.md) and [BUKTI_47_ATURAN.md](BUKTI_47_ATURAN.md).
- The Java Swing frontend compiles for Java 11 and builds with the Maven that ships with NetBeans. `UjiModel` (34 checks) and `UjiAplikasi` (38 checks, pressing the real buttons against a running backend) pass on macOS with JDK 17.
- Simultaneous orders, payments, cancellations, ticket scans and schedule shutdowns run as separate processes in `ConcurrencyTest`.
- Migrations run forwards and backwards.
- All pages were opened in Chrome at 320, 390, 820 and 1440 px, and in the macOS WebKit engine at 390 and 1280 px. There were no JavaScript errors and no sideways scrolling.
- `composer audit` reports no known vulnerabilities.

## Not verified

- The Java app on Windows, and started from inside the NetBeans window.
- A physical phone, a printed ticket, and the live camera scanner.
- Password reset mail sent through a real mail server.
- Load from many visitors.

## Not done

- HTTPS, `APP_DEBUG=false`, a scheduler on a server, database backups, and replacing the development passwords.

**The site runs on a laptop for development and demonstration. It is not deployed and not ready for the public.**
