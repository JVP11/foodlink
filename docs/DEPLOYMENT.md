# Deployment

## Local XAMPP
1. Install XAMPP and start Apache + MySQL
2. Copy project to `C:\xampp\htdocs\foodlink` (Windows) or configure a vhost/document root to this folder on Linux
3. Visit phpMyAdmin → import `database/foodlink.sql`
4. Copy `config/config.example.php` to `config/config.php` if needed
5. Set `base_url` (e.g. `http://localhost/foodlink`)
6. Set DB user/password (XAMPP default often `root` / empty)
7. Open `/setup/create-admin.php`, create admin, then delete the script
8. Register provider/receiver accounts and verify orgs in admin panel

## InfinityFree / PHP shared hosting
1. Create hosting account and MySQL database
2. Import schema via phpMyAdmin
3. Upload application files (no Node.js required)
4. Configure production DB credentials and `base_url`
5. Set `environment` => `production`
6. Ensure `storage/uploads` is writable
7. Test register/login/listings/reservations/collections/admin
8. Confirm `config/` is not downloadable
9. Review host PHP version and file placement rules

Do not claim the site is live until deployment and testing are completed.
