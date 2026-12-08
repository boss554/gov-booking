# Maritime Heritage Museum — Booking System

Ticket booking, gate scanning and back office for a museum, rebuilt from a reference video.

| Folder | What | Stack |
| --- | --- | --- |
| `frontend/` | Public site, visitor booking + wallet, gate scanner, admin | Nuxt 4, Vue 3, TypeScript, Tailwind CSS 4, Pinia |
| `backend/` | REST API (`/api/v1`) | Laravel 12, Sanctum, MySQL/MariaDB |
| `deploy/` | Production config: Nginx, PM2, Supervisor, cron, deploy script | — |
| `document/` | Video analysis and technical architecture | Markdown |

## Requirements

- PHP 8.2+ with `pdo_mysql` (XAMPP: `/opt/lampp/bin/php`)
- Composer 2 (installed at `~/.local/bin/composer`)
- Node.js 22+ and npm 10+
- MySQL 8 or MariaDB 10.4+ (XAMPP)

On this machine, put XAMPP and Composer on the `PATH` first:

```bash
export PATH=/opt/lampp/bin:$HOME/.local/bin:$PATH
```

## First-time setup

```bash
# 1. Start MySQL (XAMPP)
sudo /opt/lampp/lampp startmysql

# 2. Create the database
mysql -uroot -e "CREATE DATABASE IF NOT EXISTS museum CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 3. Backend: tables, venues, the 24 prices, settings, countries/states, staff (+ demo bookings)
cd backend
composer install
php artisan migrate:fresh --seed

# 4. Frontend
cd ../frontend
npm install
```

`backend/.env` and `frontend/.env` are already configured for local development.
The API accepts browser calls from both `http://localhost:3000` and `http://127.0.0.1:3000` (`CORS_ALLOWED_ORIGINS`).
`SEED_DEMO_DATA=true` adds five sample visitors with bookings so the admin screens have data.

## Running in development

```bash
# Terminal 1 — API on http://localhost:8000
cd backend && php artisan serve

# Terminal 2 — queue worker (sends booking confirmations; e-mails go to storage/logs/laravel.log)
cd backend && php artisan queue:work

# Terminal 3 — website on http://localhost:3000
cd frontend && npm run dev
```

`composer run dev` in `backend/` starts the API, a queue worker and the log viewer together.

### Accounts

| Who | How to sign in |
| --- | --- |
| Visitor | `/sign-in` with any mobile number. The code is shown on screen in development ("Development mode") and written to `backend/storage/logs/sms.log`. The demo visitor Arjun Mehta uses `98765 00001`. |
| Super admin | `/staff-login` — `super@museum.local` / `Super@123` → `/admin` |
| Scanner (all venues) | `scanner@museum.local` / `Scan@123` → `/scanner` |
| Scanner (submarine only) | `submarine.gate@museum.local` / `Scan@123` |

## Screens

| Area | Routes |
| --- | --- |
| Public | `/`, `/what-to-see`, `/tickets-prices`, `/plan-your-visit` |
| Visitor | `/sign-in`, `/book` (4 steps), `/bookings/{ref}/confirmation`, `/my-tickets`, `/my-tickets/{code}` |
| Gate | `/staff-login`, `/scanner` |
| Admin | `/admin`, `/admin/bookings`, `/admin/tickets`, `/admin/scans`, `/admin/visitors` |
| Super admin | `/admin/pricing`, `/admin/venues`, `/admin/faqs`, `/admin/gates`, `/admin/staff`, `/admin/settings` |

### What the super admin manages

Everything visitors see comes from the database and can be changed in the back office — no code changes needed:

| Screen | Adds / edits |
| --- | --- |
| Venues | New venues (single entry or numbered rooms), name, short name, text, highlights, room names, duration, capacity, bookable switch, icon, colour and all 6 prices. New venues appear at once on the public site, in booking, pricing, filters, charts and at the gates. |
| Pricing | All prices for every venue, Indian and foreign rates |
| FAQs | Questions on Plan your visit (add, edit, reorder, hide) |
| Gates | Scanning points, assigned to staff accounts |
| Staff | Scanner / admin / super admin accounts, gate and venue access |
| Settings | Museum name, contact, address, directions, opening hours, closing day, booking window, group size, same-day cutoff, venue capacity |

## Checks

```bash
cd backend  && php artisan test && ./vendor/bin/pint --test
cd frontend && npm run lint && npm run typecheck && npm run build
```

The backend feature tests replay the scenarios from the video: OTP sign-in, the ₹1,150 basket,
closed days and capacity, cancellation, every scanner allow/deny rule across the library's six chambers,
roles, pricing, staff and settings.

## API quick test

```bash
curl http://localhost:8000/api/v1/health
curl http://localhost:8000/api/v1/venues
curl -X POST http://localhost:8000/api/v1/auth/otp -H 'Content-Type: application/json' \
     -d '{"country_code":"+91","mobile":"9876500001"}'
curl -X POST http://localhost:8000/api/v1/staff/login -H 'Content-Type: application/json' \
     -d '{"email":"super@museum.local","password":"Super@123"}'
# then: curl -H "Authorization: Bearer <token>" http://localhost:8000/api/v1/admin/overview
```

Full endpoint reference: `document/02-technical-architecture.md`.

## Production

See `deploy/`:

1. Server: Nginx, PHP-FPM 8.2+, MySQL 8, Node 22, PM2, Supervisor.
2. Copy `deploy/backend.env.production` to `backend/.env` and fill in the secrets (`APP_KEY`, DB, mail).
3. `deploy/nginx-api.conf` and `deploy/nginx-frontend.conf` into `/etc/nginx/sites-enabled/` (replace `example.com`).
4. `deploy/supervisor-worker.conf` into `/etc/supervisor/conf.d/`; `deploy/crontab` into `/etc/cron.d/museum`.
5. First deploy: `php artisan migrate --force --seed` (with `SEED_DEMO_DATA=false`), then change the seeded staff passwords.
6. Every deploy: `deploy/deploy.sh`.

The app refuses to boot in production if `APP_DEBUG` or `OTP_EXPOSE_IN_RESPONSE` is true.

## Known gaps

- **SMS and payment are placeholders**: SMS is written to a log file and payments are simulated. A real provider
  (for example MSG91 and Razorpay) needs a driver class in `backend/app/Sms` / `backend/app/Payments`.
- **City is a text field**: countries and states are searchable lists; no open city dataset small enough to bundle was found.

## Data credits

Countries and states: [countries-states-cities-database](https://github.com/dr5hn/countries-states-cities-database) (ODbL).
