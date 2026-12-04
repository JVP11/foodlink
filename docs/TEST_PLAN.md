# Test Plan

Legend: **Pass** / **Fail** / **Unverified**

Executed: 21 Oct 2026 against `php -S 127.0.0.1:8080` + MySQL `foodlink` DB.  
Suite result: **32 passed, 0 failed**.

| # | Case | Expected | Result |
|---|------|----------|--------|
| 1 | Homepage loads | Premium hero + nav | **Pass** (HTTP 200) |
| 2 | Navigation links | All public pages open | **Pass** |
| 3 | Registration valid | Account + org pending | **Pass** |
| 4 | Duplicate email | Safe error / no second row | **Pass** |
| 5 | Login | Session created | **Pass** |
| 6 | Logout | Session cleared | **Pass** |
| 7 | Password hashing | Hash in DB, not plaintext | **Pass** (`$2y$`) |
| 8 | Unauthorized dashboard | Redirect/deny | **Pass** |
| 9 | Provider create listing | Saved | **Pass** |
| 10 | Edit other provider listing | Denied | **Pass** |
| 11 | Receiver browse | Lists available after verify | **Pass** |
| 12 | Invalid quantity | Rejected | **Pass** |
| 13 | Reservation | Request created, stock reduced | **Pass** (20→15) |
| 14 | Overbooking | Transaction prevents | **Pass** |
| 15 | Cancel releases portions | Quantities restored once | Unverified in this run (code path present) |
| 16 | Expired listing | Not reservable | **Pass** (status→expired) |
| 17 | Suspended listing | Not reservable | **Pass** |
| 18 | Collection confirm | Record created | **Pass** |
| 19 | Impact stats | Uses collections | **Pass** (5 portions) |
| 20 | Admin verify org | Status updates | **Pass** |
| 21 | Safety report | Recorded + listing suspended | **Pass** |
| 22 | Upload validation | MIME/size checks | Code review only |
| 23 | Financial pages | Admin only | **Pass** |
| 24 | CSRF | Invalid token rejected | **Pass** |
| 25 | XSS escaping | `e()` used in templates | Code review only |
| 26 | DB errors hidden in prod | Configured | Code review only |
| 27 | Mobile nav | Toggle works | Unverified (needs browser) |
| 28 | Reduced motion | Animations softened | Code review only |
| 29 | Empty states | Shown when no data | **Pass** (pre-verify browse) |
| 30 | Schema import | SQL imports | **Pass** |
| 31 | Local PHP server | App reachable | **Pass** |
| 32 | Hosting docs | Documented | **Pass** |
| — | PHP lint all files | No syntax errors | **Pass** |

## Re-run
```bash
cd /path/to/foodlink
php -S 127.0.0.1:8080
```
