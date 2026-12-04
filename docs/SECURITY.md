# FoodLink Security

## Authentication
- `password_hash` / `password_verify`
- Session cookie: httponly, samesite Lax, secure when HTTPS
- Session ID regeneration on login
- Login attempt throttling via session rate limits
- No hard-coded admin password; use `setup/create-admin.php` once, then delete

## Authorization
Server-side `require_role()` on dashboards/actions. Ownership checks on listing edits. Financial pages admin-only.

## CSRF
Tokens stored in session; `csrf_field()` / `require_csrf()` on state-changing POSTs.

## Input / output
Server-side validation helpers; PDO prepared statements; `e()` for HTML escaping.

## Uploads
MIME allow-list (JPEG/PNG/WebP), 2MB limit, random filenames, upload `.htaccess` denies PHP execution. Prefer storing outside web root when hosting allows; shared hosting fallback documented.

## Production
Set `environment` to `production` (hide errors), use least-privilege DB user, protect `config/`, remove setup script, force HTTPS at host level when available.

## Limitations
Shared hosting may not allow uploads outside document root. Email/SMS not sent unless configured. No payment card storage. Document verification does not prove legitimacy without human review.
