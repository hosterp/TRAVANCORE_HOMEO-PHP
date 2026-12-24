# New Setup and Seeding (Windows + MySQL)

Use these steps for a brand-new empty database. Do not run the seeders on an existing or live database: `DemoMasterSeeder` and `StockInvoiceSeeder` use `updateOrCreate` and reset demo stock and master values when they run.

## 1. Requirements

- Windows 10/11 with PowerShell.
- PHP 8.2 or newer with these extensions enabled in `php.ini`: `pdo_mysql`, `mbstring`, `openssl`, `xml`, `curl`, `zip`. Check with:
  ```powershell
  php -m | Select-String pdo_mysql
  ```
- Composer.
- MySQL 8 or MariaDB running locally on port `3306` (for example XAMPP, Laragon, or MySQL Installer).
- Git Bash or WSL is needed only if you run `scripts/install.sh` for an empty project folder.

## 2. Install dependencies

From the project folder in PowerShell:

```powershell
composer install
```

`scripts/install.sh` is only for an empty project folder. On an existing project it skips the `custom/` overlay and only runs `composer install` if `vendor/autoload.php` is missing. It never deletes or overwrites current files.

## 3. Configure `.env`

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

Set the database values in `.env`:

```ini
APP_ENV=local
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=homeo_laravel
DB_USERNAME=root
DB_PASSWORD=your_password

QUEUE_CONNECTION=database

# Local or simple setup without a queue worker:
AUDITING_QUEUE=false

# Production with a worker:
# AUDITING_QUEUE=true
```

Create the empty database first. In MySQL Command Line or phpMyAdmin:

```sql
CREATE DATABASE homeo_laravel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Or from PowerShell:

```powershell
mysql -u root -p -e "CREATE DATABASE homeo_laravel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

Make sure `DB_USERNAME` and `DB_PASSWORD` in `.env` match your local MySQL user.

## 4. Migrate and seed a brand-new database

```powershell
php artisan migrate --seed
```

`DatabaseSeeder` runs these seeders in order:

1. `PharmacyHomeSeeder`:
   - Creates or updates the login `admin@homeo.local` with password `password` and staff password `staff123`.
   - Creates the dashboard home cards.
   - Creates a demo customer.
2. `DemoMasterSeeder`:
   - Creates demo groups, potencies, packings, companies, racks, medicines, customers, supplier, discounts, doctor, responsible person, bank detail, fiscal year, account period, and two stock batches.
3. `StockInvoiceSeeder`:
   - Creates another demo group, supplier, customer, and stock batches `BATCH-701`, `BATCH-702`, `BATCH-703`.

Migrations run before seeders. The `users.is_admin` migration marks existing users with id `1` or emails `admin@homeo.local` and `admin@gmail.com` as admin. On a brand-new database those users do not exist yet when the migration runs, so `PharmacyHomeSeeder` creates `admin@homeo.local` with `is_admin = false`. After `php artisan migrate --seed`, promote the seeded admin once:

```powershell
php artisan tinker --execute 'App\Models\User::where("email", "admin@homeo.local")->update(["is_admin" => true]);'
```

After the first login, change the admin password and staff password. To make another user an admin:

```powershell
php artisan tinker --execute 'App\Models\User::where("email", "you@example.com")->update(["is_admin" => true]);'
```

If you do not want demo data, run only migrations:

```powershell
php artisan migrate
```

Then add your own admin user and masters.

## 5. Seed only some data later

```powershell
php artisan db:seed --class=PharmacyHomeSeeder
php artisan db:seed --class=DemoMasterSeeder
php artisan db:seed --class=StockInvoiceSeeder
```

Remember that these seeders update existing demo rows by fixed names or batches.

## 6. Run the app

```powershell
php artisan serve --port=8088
```

Open `http://127.0.0.1:8088`.

Windows normally allows the project folder to write to `storage/` and `bootstrap/cache/`. If you get a permission error, make sure those folders are writable by your Windows user (for example, avoid read-only folders or restricted folder security settings). On Linux, allow the web server user to write:

```bash
chmod -R ug+rwX storage bootstrap/cache
# Example for www-data; adjust for your server user:
sudo chown -R www-data:www-data storage bootstrap/cache
```

## 7. Queue worker

- Local, no worker: set `AUDITING_QUEUE=false`. Audit rows are written during the request.
- Production, queued: set `AUDITING_QUEUE=true` and run a worker permanently:

```powershell
php artisan queue:work database --queue=audit --sleep=3 --tries=3
```
