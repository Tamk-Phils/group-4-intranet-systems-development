# TeamBoard — Internal Announcement System (CENP6310)

**TeamBoard** is a Laravel-based intranet employee directory, internal notice board, and secure document-sharing portal built for **CENP6310: Intranet Systems Development** (Group 4), backed by **Supabase (PostgreSQL & Storage)**.

---

## Core Features Implemented
- **Authentication & Role-Based Access Control**: Session-based authentication, Bcrypt password hashing, `role` middleware (`admin`, `manager`, `employee`), and defensive HTTP security headers (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`).
- **Employee Directory & Departments**: Searchable/filterable staff directory, department directory, profile management, and Admin CRUD.
- **Internal Notice Board**: Pinned and categorized announcements (`general`, `urgent`, `policy`, `event`, `it`), expiration dates, XSS-escaped Blade rendering, and AJAX comments using `X-CSRF-TOKEN`.
- **Secure Document Sharing**: Upload validation (size + allowed MIME types), private storage outside `public/`, optional Supabase Storage mirroring, and download tracking.
- **JSON REST API (`/api/v1/*`)**: Versioned Eloquent API resources for employees, announcements, documents, and Supabase connectivity status.
- **Operations & Maintenance**: Dedicated `teamboard` audit log channel, `php artisan teamboard:backup` command (PostgreSQL `pg_dump` + JSON fallback), and Apache VirtualHost template (`deploy/apache-teamboard.conf`).

---

## Setup Instructions

1. **Install dependencies**
   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

2. **Configure Supabase PostgreSQL in `.env`**
   Paste your Supabase **Session Pooler** connection details into `.env` (never commit `.env` to GitHub):
   ```dotenv
   DB_CONNECTION=pgsql
   DB_HOST=aws-0-<region>.pooler.supabase.com
   DB_PORT=5432
   DB_DATABASE=postgres
   DB_USERNAME=postgres.<project_ref>
   DB_PASSWORD=<your-db-password>
   DB_SSLMODE=require

   SUPABASE_URL=https://<project_ref>.supabase.co
   SUPABASE_ANON_KEY=<your-publishable-or-anon-key>
   SUPABASE_STORAGE_BUCKET=teamboard-documents
   ```
   *(For quick offline local development, `DB_CONNECTION=sqlite` also works out of the box.)*

3. **Run migrations & seed starter data**
   ```bash
   php artisan migrate --seed
   ```
   Seeded demo accounts (password: `Password123!`):
   - Admin: `admin@teamboard.local`
   - Manager: `ops@teamboard.local`
   - Employee: `employee@teamboard.local`

4. **Run locally**
   ```bash
   php artisan serve
   ```
   Or configure Apache using `deploy/apache-teamboard.conf`.

5. **Run tests & backups**
   ```bash
   php artisan test
   php artisan teamboard:backup
   ```

---

## Vercel Deployment Preparation

This repository includes a FrankenPHP container setup (`Dockerfile`, `Caddyfile`, and `vercel.json`) for Vercel's Container runtime. The image builds the Vite assets and serves Laravel from `public/`; it does not include `.env` or local credentials.

Before deploying:

1. Import this GitHub repository into Vercel with the project root set to the repository root. Vercel's Container runtime is currently in beta.
2. Set these Production and Preview environment variables in Vercel:
   ```dotenv
   APP_ENV=production
   APP_DEBUG=false
   APP_KEY=base64:<generated Laravel key>
   APP_URL=https://<your-vercel-domain>
   LOG_CHANNEL=stderr
   DB_CONNECTION=pgsql
   DB_HOST=<Supabase session-pooler host>
   DB_PORT=5432
   DB_DATABASE=postgres
   DB_USERNAME=postgres.<project_ref>
   DB_PASSWORD=<database password>
   DB_SSLMODE=require
   SESSION_DRIVER=database
   CACHE_STORE=database
   QUEUE_CONNECTION=database
   SUPABASE_URL=https://<project_ref>.supabase.co
   SUPABASE_ANON_KEY=<publishable-or-anon-key>
   SUPABASE_SERVICE_ROLE_KEY=<service-role-key>
   SUPABASE_STORAGE_BUCKET=teamboard-documents
   ```
   Generate `APP_KEY` once with `php artisan key:generate --show`; use a distinct stable key per Vercel environment and never commit it.
3. Apply migrations against the production database as a release step, not during container startup:
   ```bash
   php artisan migrate --force
   ```
4. Configure persistent document storage before enabling production uploads. `DocumentController` currently stores and downloads files from Laravel's local disk; Vercel container files are ephemeral and not shared across instances. Supabase mirroring is currently only a secondary copy, not the source used by downloads. Upload and download storage must be switched to Supabase Storage (or another object store) before this feature is production-ready.
5. Keep sessions and cache on the shared database (or configure a shared Redis service). Do not use SQLite or file-based storage in Vercel containers.
6. Deploy with Vercel Git integration or `vercel deploy --prod` after linking the project. Verify the public landing page, sign-in flow, and `/up` health endpoint.

The Vercel PHP community runtime is archived; this project uses the currently documented container approach instead. See Vercel's [Laravel Docker deployment guide](https://vercel.com/kb/guide/laravel-php-with-docker) for runtime details and platform limits.

---

## Group 4 Contributor Guide (5-Member Division)

To avoid merge conflicts, **Member 1** maintains `main` and core files, while **Members 2–5** each work on their own branch and isolated files before opening a Pull Request to `main`:

| Member | Branch | Scope & Course Outline Focus | Files Owned |
| :--- | :--- | :--- | :--- |
| **Member 1 (Lead)** | `main` | Core Laravel + Supabase architecture, Auth, RBAC Middleware, Directory/Notices/Documents CRUD, REST APIs, Security, Logging, Backups, Core Tests (Weeks 1, 2, 4, 5, 6, 7, 8, 9, 10) | Core `app/`, `config/`, `routes/`, `resources/views/`, `tests/Feature/` |
| **Member 2** | `feature/member2-seeders` | Extended Factories & Seeders for demo staff/notices + Unit tests (Weeks 5, 9) | `database/seeders/DemoTeamSeeder.php`, `database/factories/*`, `tests/Unit/DirectoryDataTest.php` |
| **Member 3** | `feature/member3-ux-wcag` | WCAG accessibility stylesheet + Intranet Guide Blade page (Week 3) | `public/css/accessibility.css`, `resources/views/pages/guide.blade.php`, `routes/pages.php` |
| **Member 4** | `feature/member4-pwa` | Progressive Web App manifest, Service Worker & print stylesheet (Weeks 3, 11) | `public/manifest.json`, `public/sw.js`, `public/css/print.css` |
| **Member 5** | `feature/member5-health-pentest` | `/health` monitoring controller + Feature test + OWASP pentest & presentation notes (Weeks 8, 10, 12) | `app/Http/Controllers/HealthController.php`, `routes/monitoring.php`, `tests/Feature/HealthCheckTest.php`, `docs/pentest-report.md` |

> `routes/web.php` and `resources/views/layouts/app.blade.php` already detect `routes/pages.php`, `routes/monitoring.php`, `public/css/accessibility.css`, `public/css/print.css`, `public/manifest.json`, and `public/sw.js` automatically when present.
