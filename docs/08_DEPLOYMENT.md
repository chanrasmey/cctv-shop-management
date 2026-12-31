# CCTV Shop ERP
## Deployment Guide

Version: v0.9.1

---

# System Requirements

- PHP 8.5
- Composer
- Node.js (LTS)
- NPM
- MySQL 8+
- Git

---

# Clone Repository

```bash
git clone https://github.com/chanrasmey/cctv-shop-management.git

cd cctv-shop-management
```

---

# Install Dependencies

```bash
composer install

npm install
```

---

# Environment

Copy

```
.env.example
```

to

```
.env
```

Generate key

```bash
php artisan key:generate
```

---

# Database

Configure

```
DB_HOST

DB_PORT

DB_DATABASE

DB_USERNAME

DB_PASSWORD
```

Run

```bash
php artisan migrate

php artisan db:seed
```

> **Note (v0.9.3+):** `db:seed` now also runs
> `RolesAndPermissionsSeeder`, which creates the Admin/Manager/Cashier
> roles and permission catalog, and automatically grants the **Admin**
> role to every pre-existing user account. Without running this after
> pulling v0.9.3 or later, existing accounts will have no role
> assigned and will not see "Users" or "Roles" in the System menu
> (this is the menu correctly hiding items the account has no
> permission for, not a bug - run the seeder to fix it). To re-run
> just this seeder on an existing database without touching other
> seed data:
>
> ```bash
> php artisan db:seed --class="Database\Seeders\RolesAndPermissionsSeeder"
> ```
>
> **If that still doesn't show Users/Roles in the sidebar** (e.g. your
> account was created *after* the seeder already ran once, so the
> "assign Admin to every pre-existing user" step never touched it),
> use the `user:promote` console command instead - it works
> regardless of timing or whether anyone can already access the
> Users/Roles pages in the UI:
>
> ```bash
> php artisan user:promote your-email@example.com
> ```
>
> This assigns the Admin role directly by email from the command
> line. Log out and back in (or just refresh) afterward.
>
> **If login itself says "This account has been deactivated"**, the
> account's `is_active` flag is false, not its role. Reactivate it
> directly:
>
> ```bash
> php artisan user:activate your-email@example.com
> ```

---

# Build Frontend

```bash
npm run build
```

For development

```bash
npm run dev
```

---

# Storage

```bash
php artisan storage:link
```

---

# Cache

```bash
php artisan optimize

php artisan config:cache

php artisan route:cache

php artisan view:cache
```

---

# Validation

Before deployment

```bash
composer dump-autoload

php artisan optimize:clear

php artisan route:list

php artisan test
```

---

# Production Checklist

☐ Environment configured

☐ Database migrated

☐ Storage linked

☐ Frontend built

☐ Tests passed

☐ Company settings configured

☐ Administrator account created

☐ Backup configured

☐ Deployment verified

---

# Upgrade Procedure

1. Backup database.
2. Pull latest code.
3. Run Composer.
4. Run migrations.
5. Build frontend.
6. Clear caches.
7. Verify application.

---

# Backup Recommendation

Daily

- Database backup

Weekly

- Storage backup

Monthly

- Full application backup