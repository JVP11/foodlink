# FoodLink

**Surplus food redistribution · PHP · MySQL · Role-based workflows**

FoodLink connects surplus lunch and dinner with organisations and receivers, using provider, receiver and administrator modules. This package is a partial source recovery from a damaged archive, not a release-ready application.

![Reconstructed preview, not a live dashboard](docs/media/recovery-preview.png)

## Recovered engineering modules
| Domain | Code |
|---|---|
| Provider | Listings, requests, reports and bidding |
| Receiver | Food browsing, reservations, collections and request bids |
| Administrator | Verification, moderation, safety, subscription, reports and audit logs |
| Application core | PDO, authentication, CSRF, validation, listings, reservations, notifications |
| Database | MySQL schema and four migration scripts |

## Architecture
![Source-derived architecture](docs/media/architecture.svg)

## Reservation workflow
![Source-derived reservation flow](docs/media/reservation-flow.svg)

## Local recovery preview
```bash
php -S 127.0.0.1:8080
```
Open `http://127.0.0.1:8080/recovery-preview.php`. This read-only page does not need a database. Do not expose the development server publicly.

## Full application prerequisites
PHP 8+, PDO MySQL and MySQL/MariaDB; restore the missing original public and setup pages first. Import `database/foodlink.sql` into a disposable database and review migration compatibility. Copy `config/config.example.php` to `config/config.php` and configure local credentials; never commit the populated file. See the original [deployment notes](docs/DEPLOYMENT.md).

## Validation

[![PHP syntax verification](https://github.com/JVP11/foodlink/actions/workflows/verify.yml/badge.svg)](https://github.com/JVP11/foodlink/actions/workflows/verify.yml)

[Archive import and lint passed](https://github.com/JVP11/foodlink/actions/runs/47272008583). [Subsequent syntax CI](https://github.com/JVP11/foodlink/actions/runs/47272341438) also passed. These are syntax checks, not application-level database tests.

PHP lint was run on all recovered PHP files and the reconstruction. No syntax errors were found. The database-backed application was not executed: the archive is incomplete and the current environment lacks the MySQL driver/server. The original test plan is retained as historical documentation, not a fresh verification.

## Documentation
- [Recovery and omissions](docs/RECOVERY.md)
- [Database](docs/DATABASE.md)
- [Security](docs/SECURITY.md)
- [Historical test plan](docs/TEST_PLAN.md)
- [Food safety](docs/FOOD_SAFETY.md)

Review all credentials, image rights and licensing before public release. No live user data or production database dump is distributed.
