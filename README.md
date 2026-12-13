# SkillBridge

SkillBridge is a student skill-exchange platform: *I teach what I know, and I learn what I need.* Students can share skills, find learning partners, arrange sessions, and grow together.

## Technology

- Laravel 12, PHP 8.2+
- MySQL or MariaDB
- Blade views and Inertia.js with React for selected pages
- Vite for frontend and server-side rendering builds

## Requirements

- PHP 8.2+ with the `pdo_mysql`, `pdo_sqlite` (tests), `mbstring`, `openssl`, and `fileinfo` extensions
- Composer
- Node.js and npm
- MySQL or MariaDB (XAMPP works)

## Local setup (Windows / XAMPP)

Run these commands from the project directory. Start MySQL in the XAMPP Control Panel first.

```powershell
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
```

Edit `.env` and set your database credentials. For the commands below, the database is named `skillbridge` and the default XAMPP MySQL user is `root` with an empty password.

```powershell
C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS skillbridge CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
php artisan key:generate
npm ci
php artisan migrate --seed
php artisan storage:link
npm run build
php artisan serve --port=8020
```

Open <http://127.0.0.1:8020>.

`php artisan migrate --seed` creates the demo accounts and sample activity. Use demo accounts only in a local development environment.

## Demo sign-in

All seeded demo accounts use the password `Password123`.

| Role | Sign-in page | Email |
|---|---|---|
| Student | `/login` | `maya@skillbridge.test` |
| Administrator | `/admin/login` | `admin@skillbridge.test` |

## Development and tests

Run `npm run dev` in a separate terminal while developing frontend assets. For a production build, run `npm run build`.

Run the test suite with:

```powershell
php artisan test
```

See [SKILLBRIDGE_DOCUMENTATION.md](SKILLBRIDGE_DOCUMENTATION.md) for the architecture, features, routes, and database details.
