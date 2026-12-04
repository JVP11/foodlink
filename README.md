# FoodLink

**Surplus food redistribution · PHP · MySQL · Role-based workflows**

A full-stack academic project connecting providers, receivers and administrators through food listings, reservations, collections and moderation workflows.

> Repository staging: this project was recovered from a truncated ZIP archive. The original root public and setup pages were missing. The recovered source and read-only reconstruction are prepared locally; full upload is pending.

## System architecture

```mermaid
flowchart TD
    P[Provider] --> UI[Role-based PHP interface]
    R[Receiver] --> UI
    A[Administrator] --> UI
    UI --> H[Action handlers]
    H --> V[Authentication / CSRF / validation]
    V --> B[Reservation and listing services]
    B --> DB[(MySQL via PDO)]
```

## Recovered modules

| Domain | Scope |
| --- | --- |
| Provider | Listings, requests, reports, bidding |
| Receiver | Browsing, reservations, collections, request bids |
| Administrator | Verification, moderation, subscriptions and audit logs |
| Application core | PDO, authentication, CSRF, validation and notifications |
| Database | MySQL schema and migration scripts |

## Validation and limitations

202 intact archive entries were recovered, including directories. 81 PHP files passed local syntax checks. The original database-backed application was not executed because of missing pages and runtime prerequisites. A reconstructed read-only preview is not a live dashboard.

Live credentials, populated dumps and uploaded user data were excluded from the prepared distribution. Review image rights and source sensitivity before full public upload. Do not deploy this recovery as a complete application.

[Engineering portfolio](https://github.com/JVP11)
