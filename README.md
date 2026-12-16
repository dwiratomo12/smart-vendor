# Smart Vendor Search

Native Laravel vendor directory for SCM teams, using PostgreSQL and PHP 8.3+.

## Features
- Vendor search, category filters and CSV export.
- Vendor and category management with transactional activity history.
- Admin-managed accounts and role-based access.
- Responsive Indonesian UI, CSRF protection and login rate limiting.

## Local setup
Requires PHP 8.3+, Composer, PostgreSQL and the PHP PostgreSQL extension.

```sh
composer install
cp .env.example .env
php artisan key:generate
# Create a dedicated PostgreSQL database/user and configure .env.
php artisan migrate --force
php artisan tinker
```

In Tinker, set a unique administrator password (replace the placeholder before execution):

```php
$password = readline('Choose a unique administrator password: ');
if (strlen($password) < 16) { throw new RuntimeException('Use at least 16 characters'); }
App\Models\User::where('email', 'admin@vendor.local')->firstOrFail()->update(['password' => Illuminate\Support\Facades\Hash::make($password)]);
unset($password);
```

Then run `php artisan serve` and log in with username `admin` and your chosen password.
The migration initializes the administrator with an unknown cryptographically random password; no shared default password is shipped.
Do not run the default example DatabaseSeeder as an account provisioning step.
The app starts with an empty vendor directory. No company data or original imports are included.

## Production
Use HTTPS, `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, a unique application key, and a dedicated least-privilege database account. Configure the web root as `public/`; keep `.env` outside public access. Run `php artisan config:cache` and `php artisan view:cache` after configuration. Back up and test database restores independently.

## Security and scope
This repository is a source-only snapshot, not a deployment backup. It excludes live credentials, vendor/contact records, database dumps, logs, screenshots, operational QA artifacts and dependencies.
Shared accounts identify the account, not the individual employee. Category rename/delete concurrent with vendor updates still requires concurrency hardening; do not treat this snapshot as a completed security audit.
No open-source license has been selected; public visibility alone does not grant a license.
