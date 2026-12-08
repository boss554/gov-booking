# Booking System — Technical Architecture

2026-09-19

The system is two apps in one repository. A Nuxt 4 frontend (public site, visitor area, gate scanner, admin) talks to a Laravel JSON API backed by MySQL 8. Laravel code follows the framework's own conventions: controllers stay thin, domain rules live in a small set of service classes, and there are no repositories, DTO layers or event buses.

## Stack and key decisions

| Area | Choice | Why |
| --- | --- | --- |
| Frontend | Nuxt 4.x, Vue 3, TypeScript, Tailwind CSS 4.x, Pinia | The requested stack. Nuxt 4 uses the `app/` source directory. |
| Backend | Laravel (latest stable, 13.x expected), PHP 8.3+ | The requested stack. The exact version is pinned in Phase 0. |
| Database | MySQL 8.4 LTS, InnoDB, utf8mb4 | Row locks for booking capacity and scan decisions |
| Auth | Laravel Sanctum API tokens (bearer) | Matches the video ("token issued, session persisted"). One mechanism for visitors and staff. |
| Staff accounts | Laravel's default `users` table and `User` model | Laravel developers already know it |
| Visitors | A separate `visitors` table and model, passwordless (OTP) | Visitors and staff have different fields and login methods |
| Money | Whole rupees as `INT UNSIGNED` in columns ending `_inr` | Every price in the video is a whole rupee. Converting to paise for a gateway is `× 100`. |
| Public IDs | Visitors only ever see `bookings.reference` and `tickets.code`. Numeric IDs appear only in admin URLs. | Stops ID guessing |
| Charts | Hand-written SVG components | Stated in the video. No chart library. |
| Queue | `database` driver | No Redis needed at first |
| Repo layout | `/frontend` and `/backend` in one git repository | One place for issues and history |

### Defaults for the open questions

Nobody has answered the open questions in the analysis doc yet, so this architecture uses these defaults. Changing any of them later is a small, local change.

- **Payment (J-1):** a `PaymentService` with a `simulated` driver marks the booking paid and issues a `PAY-XXXXXXXXXX` reference. A `payments` table is included now, so a Razorpay driver can be added later without changing the schema.
- **Nationality (J-5):** the booker's country sets the default rate for new visitors only. Each visitor's own nationality choice is kept.
- **Admin role (J-9):** the `admin` role gets read-only access to Overview, Bookings, Tickets, Scan log and Visitors, and can run the expiry sweep. Only `superadmin` can see Pricing, Staff and Settings.
- **FAQ (J-6/7):** static content in the frontend. No table.
- **Gates (J-10):** a `gates` table. Each staff account has one optional default gate.
- **Pagination (J-12):** 25 rows per page on every admin list.

Phase numbers match the analysis doc: Phase 0 is scaffolding and Phase 1 is the UI kit.

## 1. Nuxt project structure

The frontend is one Nuxt 4 app with three layouts. Public pages render on the server. The visitor, scanner and admin areas render only in the browser. Components are auto-imported from their folders, so the folder path is the component name (`booking/BasketCard.vue` becomes `<BookingBasketCard>`).

```
frontend/
├─ nuxt.config.ts
├─ package.json  tsconfig.json  .env.example
├─ public/                      favicon.svg, og-image.png, robots.txt
└─ app/
   ├─ app.vue                   <NuxtLayout><NuxtPage/></NuxtLayout> + <UiToastHost/> + <UiConfirmHost/>
   ├─ app.config.ts             brand name, contact fallbacks
   ├─ error.vue                 404 / 500 page in the public style
   ├─ assets/css/main.css       @import "tailwindcss"; @theme { colours, fonts, radius, shadows }
   ├─ layouts/
   │  ├─ default.vue            SiteHeader + slot + SiteFooter
   │  ├─ scanner.vue            ScannerTopBar + slot (dark)
   │  └─ admin.vue              AdminSidebar + AdminTopbar + slot
   ├─ pages/
   │  ├─ index.vue              Home
   │  ├─ what-to-see.vue
   │  ├─ tickets-prices.vue
   │  ├─ plan-your-visit.vue
   │  ├─ sign-in.vue            mobile number + OTP (two steps, one page)
   │  ├─ staff-login.vue
   │  ├─ book.vue               4-step wizard
   │  ├─ bookings/[reference]/confirmation.vue
   │  ├─ my-tickets/index.vue   tabs: upcoming | live | history (?tab=)
   │  ├─ my-tickets/[code].vue  ticket detail
   │  ├─ scanner/index.vue
   │  └─ admin/
   │     ├─ index.vue           Overview
   │     ├─ bookings.vue        list + detail modal (?ref=MHM-XXXX-XXXX)
   │     ├─ tickets.vue
   │     ├─ scans.vue
   │     ├─ visitors.vue
   │     ├─ pricing.vue
   │     ├─ staff.vue
   │     └─ settings.vue
   ├─ components/
   │  ├─ ui/        Button, Input, Select, Combobox, Checkbox, Toggle, Segmented, Tabs, Pill,
   │  │             StatusBadge, Card, Modal, ConfirmHost, ToastHost, Callout, Spinner,
   │  │             EmptyState, Avatar, Eyebrow, IconTile, Barcode, Money, FormField, DatePicker
   │  ├─ site/      Header, Footer, Logo, WaveDivider
   │  ├─ home/      Hero, HeroTicket, VenueTeaser, GardenStrip, HowItWorks, BarcodeRules, CtaCard
   │  ├─ venue/     DetailRow, TariffCard, NationalityToggle
   │  ├─ auth/      PromoPanel, MobileForm, OtpForm
   │  ├─ booking/   Stepper, StepDatePlaces, StepVisitors, StepDetails, StepReview,
   │  │             VenueSelectCard, VisitorRow, BasketCard, PaymentSummary
   │  ├─ ticket/    TicketCard, ChamberCells, EntryTimeline, BookingCard, AvailabilityList
   │  ├─ scanner/   TopBar, GateConfig, ResultCard, BarcodeInput, SessionLog
   │  └─ admin/     Sidebar, Topbar, KpiCard, FilterBar, DataTable, BookingDetailModal,
   │                TariffEditorCard, StaffCard, StaffFormModal, SettingsCard,
   │                chart/AreaChart, chart/DonutChart, chart/BarChart
   ├─ composables/
   │  ├─ useApi.ts              the only place that calls the backend (see section 8)
   │  ├─ useToast.ts
   │  ├─ useConfirm.ts          promise-based confirm dialog
   │  ├─ useBarcodeCapture.ts   global keystroke capture for wireless readers
   │  └─ useFormErrors.ts       maps a 422 response onto field errors
   ├─ stores/
   │  ├─ visitorAuth.ts
   │  ├─ staffAuth.ts
   │  ├─ booking.ts             wizard state
   │  └─ siteSettings.ts        public settings (hours, closing day, contact)
   ├─ middleware/
   │  ├─ visitor.ts             not signed in -> /sign-in?redirect=
   │  ├─ staff.ts               not signed in -> /staff-login; checks meta.roles
   │  └─ guest.ts               signed-in visitor on /sign-in -> /book
   ├─ plugins/
   │  └─ auth.client.ts         restores both sessions from cookies on first load
   ├─ types/api.ts             response types, one interface per API resource
   └─ utils/
      ├─ format.ts              formatInr(), formatDate(), formatTime()
      ├─ venues.ts              venue slug -> icon, colour classes, short label
      └─ faq.ts                 static FAQ content
```

### nuxt.config.ts essentials

```ts
export default defineNuxtConfig({
  compatibilityDate: '2026-09-01',
  modules: ['@pinia/nuxt', '@nuxt/icon', '@nuxt/fonts', '@vueuse/nuxt'],
  css: ['~/assets/css/main.css'],
  vite: { plugins: [tailwindcss()] },
  runtimeConfig: {
    apiBaseServer: '',                 // NUXT_API_BASE_SERVER (SSR calls, internal URL)
    public: { apiBase: '', siteUrl: '', showDemoAccounts: false },
  },
  routeRules: {
    '/': { swr: 300 },
    '/what-to-see': { swr: 300 },
    '/tickets-prices': { swr: 60 },
    '/plan-your-visit': { swr: 300 },
    '/sign-in': { ssr: false },
    '/staff-login': { ssr: false },
    '/book': { ssr: false },
    '/bookings/**': { ssr: false },
    '/my-tickets/**': { ssr: false },
    '/scanner/**': { ssr: false },
    '/admin/**': { ssr: false },
  },
})
```

### Page meta conventions

- Public pages use the default layout. No meta is needed.
- Visitor pages: `definePageMeta({ middleware: 'visitor' })`.
- Scanner: `definePageMeta({ layout: 'scanner', middleware: 'staff', roles: ['scanner', 'admin', 'superadmin'] })`.
- Admin: `definePageMeta({ layout: 'admin', middleware: 'staff', roles: ['admin', 'superadmin'] })`. Pricing, Staff and Settings use `roles: ['superadmin']`.

## 2. Laravel project structure

The backend is a standard Laravel app, installed with `php artisan install:api`. Controllers are grouped in folders by who calls them. Business rules live in `app/Services`. Everything else uses the framework defaults.

```
backend/
├─ app/
│  ├─ Enums/
│  │  ├─ BookingStatus.php      confirmed | completed | expired | cancelled
│  │  ├─ TicketStatus.php       active | partly_used | fully_used | cancelled | expired
│  │  ├─ EntitlementState.php   pending | inside | completed
│  │  ├─ EntryRule.php          always_open | single | rooms
│  │  ├─ Category.php           adult | child | senior
│  │  ├─ Nationality.php        indian | foreign
│  │  ├─ StaffRole.php          scanner | admin | superadmin
│  │  ├─ ScanDirection.php      auto | entry | exit
│  │  ├─ ScanResult.php         allowed | denied
│  │  └─ DenyReason.php         NOT_FOUND, CANCELLED, WRONG_DATE, EXPIRED, VENUE_NOT_BOOKED,
│  │                            ALREADY_INSIDE, INSIDE_ANOTHER_ROOM, INSIDE_ANOTHER_VENUE,
│  │                            ROOM_ALREADY_USED, VENUE_COMPLETED, NOT_INSIDE,
│  │                            GATE_NOT_ALLOWED, ROOM_REQUIRED
│  ├─ Http/
│  │  ├─ Controllers/
│  │  │  ├─ Controller.php
│  │  │  ├─ Public/    VenueController, TariffController, SettingController, GeoController
│  │  │  ├─ Visitor/   OtpController, ProfileController, BookingConfigController,
│  │  │  │             QuoteController, BookingController, TicketController
│  │  │  ├─ Staff/     AuthController, ScanController
│  │  │  └─ Admin/     OverviewController, BookingController, TicketController, ScanLogController,
│  │  │                VisitorController, TariffController, StaffController,
│  │  │                SettingController, ExpirySweepController
│  │  ├─ Middleware/   EnsureVisitor, EnsureStaffRole
│  │  ├─ Requests/     (section 12)
│  │  └─ Resources/    (section 13)
│  ├─ Models/          (section 11)
│  ├─ Services/        (section 10)
│  ├─ Sms/
│  │  ├─ SmsSender.php         interface: send(string $to, string $text): void
│  │  ├─ LogSmsSender.php      dev: writes to storage/logs/sms.log
│  │  └─ Msg91SmsSender.php    production (provider still to be chosen)
│  ├─ Payments/
│  │  ├─ PaymentGateway.php    interface: charge(Booking): PaymentResult
│  │  └─ SimulatedGateway.php
│  ├─ Mail/            BookingConfirmedMail.php (Markdown mailable)
│  ├─ Jobs/            SendBookingConfirmation.php (e-mail + SMS, writes deliveries)
│  ├─ Console/Commands/ExpireTickets.php     tickets:expire
│  ├─ Policies/        BookingPolicy.php, TicketPolicy.php
│  └─ Providers/AppServiceProvider.php        bindings, rate limiters, Model::shouldBeStrict()
├─ bootstrap/app.php  routes, middleware aliases, exception rendering (section 15)
├─ config/
│  ├─ museum.php       OTP length/ttl/attempts, token lifetimes, code alphabet, dev flags
│  └─ services.php     sms + payment driver credentials
├─ database/
│  ├─ migrations/      one migration per table (section 3)
│  ├─ factories/       Visitor, User, Booking, Ticket
│  └─ seeders/
│     ├─ DatabaseSeeder.php
│     ├─ VenueSeeder.php        4 venues, 6 library rooms, highlights
│     ├─ TariffSeeder.php       24 prices from the video
│     ├─ SettingSeeder.php
│     ├─ GeoSeeder.php          countries / states / cities from a bundled JSON file
│     ├─ StaffSeeder.php        super@museum.local, scanner@museum.local, gate GATE-VL1W
│     └─ DemoDataSeeder.php     optional: sample visitors and bookings for the admin
├─ resources/views/mail/booking-confirmed.blade.php
├─ routes/
│  ├─ api.php          all endpoints, grouped by prefix and middleware
│  └─ console.php      Schedule::command('tickets:expire')->dailyAt('00:05')
└─ tests/
   ├─ Feature/Public/  Visitor/  Staff/  Admin/   one file per controller
   └─ Unit/            PricingServiceTest, ScanDecisionServiceTest
```

### routes/api.php outline

```php
Route::prefix('v1')->group(function () {
    // Public
    Route::get('venues', [Public\VenueController::class, 'index']);
    Route::get('tariff', [Public\TariffController::class, 'index']);
    Route::get('settings', [Public\SettingController::class, 'show']);
    Route::get('geo/countries', [Public\GeoController::class, 'countries']);
    Route::get('geo/states', [Public\GeoController::class, 'states']);
    Route::get('geo/cities', [Public\GeoController::class, 'cities']);

    // Visitor auth
    Route::post('auth/otp', [Visitor\OtpController::class, 'request'])->middleware('throttle:otp-request');
    Route::post('auth/otp/verify', [Visitor\OtpController::class, 'verify'])->middleware('throttle:otp-verify');

    Route::middleware(['auth:sanctum', 'visitor'])->group(function () {
        Route::post('auth/logout', [Visitor\OtpController::class, 'logout']);
        Route::get('me', [Visitor\ProfileController::class, 'show']);
        Route::get('booking-config', [Visitor\BookingConfigController::class, 'show']);
        Route::post('bookings/quote', [Visitor\QuoteController::class, 'store']);
        Route::get('bookings', [Visitor\BookingController::class, 'index']);
        Route::post('bookings', [Visitor\BookingController::class, 'store']);
        Route::get('bookings/{booking:reference}', [Visitor\BookingController::class, 'show']);
        Route::post('bookings/{booking:reference}/cancel', [Visitor\BookingController::class, 'cancel']);
        Route::get('tickets', [Visitor\TicketController::class, 'index']);
        Route::get('tickets/{ticket:code}', [Visitor\TicketController::class, 'show']);
    });

    // Staff
    Route::post('staff/login', [Staff\AuthController::class, 'login'])->middleware('throttle:staff-login');
    Route::middleware(['auth:sanctum', 'staff'])->prefix('staff')->group(function () {
        Route::post('logout', [Staff\AuthController::class, 'logout']);
        Route::get('me', [Staff\AuthController::class, 'me']);
        Route::post('scans', [Staff\ScanController::class, 'store'])->middleware('throttle:scans');
    });

    // Admin
    Route::middleware(['auth:sanctum', 'staff:admin,superadmin'])->prefix('admin')->group(function () {
        // overview, bookings, tickets, scans, visitors, expiry sweep
        Route::middleware('staff:superadmin')->group(function () {
            // tariff, staff, settings
        });
    });
});
```

## 3. MySQL schema

There are 22 application tables plus Laravel's own. The rules below apply to every table.

- Engine InnoDB, charset `utf8mb4`, collation `utf8mb4_unicode_ci`.
- `id` is `BIGINT UNSIGNED AUTO_INCREMENT` primary key.
- `created_at` / `updated_at` are `TIMESTAMP NULL` (Laravel `timestamps()`).
- Enums are stored as `VARCHAR(20)` and cast to PHP enums in the model. This avoids `ALTER TABLE` when a value is added.
- Money is `INT UNSIGNED` whole rupees.
- Times are stored in UTC, and `APP_TIMEZONE=Asia/Kolkata` is used for display. `visit_date` is a plain `DATE` in museum local time.

### 3.1 Identity and staff

#### visitors

| Column | Type | Null | Notes |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | no | PK |
| mobile | VARCHAR(20) | no | E.164, e.g. `+919876500001` |
| name | VARCHAR(120) | yes | Filled at booking step 3 |
| email | VARCHAR(190) | yes |  |
| country\_id | BIGINT UNSIGNED | yes | FK countries |
| state\_id | BIGINT UNSIGNED | yes | FK states |
| city\_id | BIGINT UNSIGNED | yes | FK cities |
| default\_nationality | VARCHAR(20) | no | `indian` \| `foreign`, default `indian` |
| last\_login\_at | TIMESTAMP | yes |  |
| created\_at, updated\_at | TIMESTAMP | yes | "Joined" in admin |

- **Unique:** `mobile`.
- **Indexes:** `email`, `name`, `created_at`.
- **FKs:** `country_id`, `state_id` and `city_id` → their tables, `ON DELETE SET NULL`.
- **Relationships:** hasMany bookings, hasMany otp\_codes (by mobile, not an FK), morphMany personal\_access\_tokens.

#### otp\_codes

| Column | Type | Null | Notes |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | no | PK |
| mobile | VARCHAR(20) | no | E.164 |
| code\_hash | VARCHAR(255) | no | `Hash::make()` of the 6 digits |
| attempts\_left | TINYINT UNSIGNED | no | Default 5 |
| expires\_at | TIMESTAMP | no | Created + 5 minutes |
| consumed\_at | TIMESTAMP | yes | Set on a successful verify |
| ip\_address | VARCHAR(45) | yes |  |
| created\_at, updated\_at | TIMESTAMP | yes |  |

- **Indexes:** `(mobile, created_at)` for the latest-code lookup and the resend cooldown. `expires_at` for pruning.
- **FKs and uniques:** none. A code exists before the visitor row does.
- **Relationships:** none (lookup by mobile). Pruned daily by `model:prune` after 24 h.

#### users (staff accounts)

| Column | Type | Null | Notes |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | no | PK |
| name | VARCHAR(120) | no |  |
| email | VARCHAR(190) | no |  |
| password | VARCHAR(255) | no | bcrypt |
| role | VARCHAR(20) | no | `scanner` \| `admin` \| `superadmin` |
| gate\_id | BIGINT UNSIGNED | yes | Default gate shown in the scanner |
| is\_active | BOOLEAN | no | Default true |
| last\_login\_at | TIMESTAMP | yes | "Last signed in" |
| remember\_token | VARCHAR(100) | yes | Laravel default, unused |
| created\_at, updated\_at | TIMESTAMP | yes |  |
| deleted\_at | TIMESTAMP | yes | Soft delete, so past scans keep their `scanned_by` |

- **Unique:** `email`.
- **Indexes:** `role`, `is_active`.
- **FK:** `gate_id` → gates.id `ON DELETE SET NULL`.
- **Relationships:** belongsTo gate, belongsToMany venues (through `user_venue_access`), hasMany scan\_events, hasMany tariffs (as `updated_by`).

#### user\_venue\_access (pivot)

| Column | Type | Null | Notes |
| --- | --- | --- | --- |
| user\_id | BIGINT UNSIGNED | no | FK users |
| venue\_id | BIGINT UNSIGNED | no | FK venues |

- **Primary key:** `(user_id, venue_id)`.
- **Index:** `venue_id`.
- **FKs:** both `ON DELETE CASCADE`.
- **Rule:** no rows for a user means every venue is allowed ("Leave all unchecked to allow every venue").

#### gates

| Column | Type | Null | Notes |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | no | PK |
| code | VARCHAR(20) | no | e.g. `GATE-VL1W` |
| name | VARCHAR(80) | no | e.g. `Main gate` |
| created\_at, updated\_at | TIMESTAMP | yes |  |

- **Unique:** `code`.
- **Relationships:** hasMany users, hasMany scan\_events.

### 3.2 Catalogue and configuration

#### venues

| Column | Type | Null | Notes |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | no | PK |
| slug | VARCHAR(30) | no | `garden`, `library`, `submarine`, `lightshow` |
| name | VARCHAR(80) | no | "Heritage Library" |
| subtitle | VARCHAR(120) | no | "Six chambers of maritime memory" |
| description | TEXT | no |  |
| duration\_minutes | SMALLINT UNSIGNED | yes | 90 / 45 / 35; null for the garden |
| entry\_rule | VARCHAR(20) | no | `always_open` \| `single` \| `rooms` |
| is\_included | BOOLEAN | no | True only for the garden (always charged, never selected) |
| is\_bookable | BOOLEAN | no | Settings → Venue availability |
| daily\_capacity | INT UNSIGNED | yes | null = unlimited |
| sort\_order | TINYINT UNSIGNED | no | Display order |
| created\_at, updated\_at | TIMESTAMP | yes |  |

- **Unique:** `slug`.
- **Index:** `sort_order`.
- **Relationships:** hasMany venue\_rooms, hasMany venue\_highlights, hasMany tariffs, belongsToMany users (access), belongsToMany bookings (through `booking_venues`), hasMany ticket\_entitlements, hasMany scan\_events.
- **Design note:** icons and colours are fixed per slug in the frontend (`utils/venues.ts`), not stored.

#### venue\_rooms

| Column | Type | Null | Notes |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | no | PK |
| venue\_id | BIGINT UNSIGNED | no | FK venues |
| number | TINYINT UNSIGNED | no | 1–6 |
| name | VARCHAR(120) | no | "Charts & cartography of the western coast" |
| created\_at, updated\_at | TIMESTAMP | yes |  |

- **Unique:** `(venue_id, number)`.
- **FK:** `venue_id` `ON DELETE CASCADE`.
- **Relationships:** belongsTo venue, hasMany ticket\_room\_visits, hasMany scan\_events.

#### venue\_highlights

| Column | Type | Null | Notes |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | no | PK |
| venue\_id | BIGINT UNSIGNED | no | FK venues |
| text | VARCHAR(200) | no | One "INSIDE" bullet |
| sort\_order | TINYINT UNSIGNED | no |  |
| created\_at, updated\_at | TIMESTAMP | yes |  |

- **Index:** `(venue_id, sort_order)`.
- **FK:** `venue_id` `ON DELETE CASCADE`.
- **Relationship:** belongsTo venue.
- **Note:** the library's INSIDE list is built from `venue_rooms`, so it has no highlight rows.

#### tariffs

| Column | Type | Null | Notes |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | no | PK |
| venue\_id | BIGINT UNSIGNED | no | FK venues |
| category | VARCHAR(20) | no | `adult` \| `child` \| `senior` |
| nationality | VARCHAR(20) | no | `indian` \| `foreign` |
| price\_inr | INT UNSIGNED | no |  |
| updated\_by | BIGINT UNSIGNED | yes | FK users |
| created\_at, updated\_at | TIMESTAMP | yes | `MAX(updated_at)` = "Tariff last changed" |

- **Unique:** `(venue_id, category, nationality)`. Exactly 24 rows.
- **FKs:** `venue_id` `ON DELETE CASCADE`; `updated_by` `ON DELETE SET NULL`.
- **Relationships:** belongsTo venue, belongsTo user (`updatedBy`).

#### settings

| Column | Type | Null | Notes |
| --- | --- | --- | --- |
| key | VARCHAR(60) | no | PK |
| value | JSON | no |  |
| updated\_at | TIMESTAMP | yes |  |

The keys are `museum_name`, `support_email`, `support_phone`, `address`, `opens_at` ("09:30"), `closes_at` ("18:00"), `closing_weekday` (1 = Monday, ISO numbering), `advance_days` (60), `max_visitors` (10) and `same_day_cutoff` ("16:00"). Reads are cached with `Cache::rememberForever('settings')` and the cache is cleared on save. There are no relationships.

#### countries / states / cities

| Table | Columns (all NOT NULL unless noted) | Unique | Indexes and FKs |
| --- | --- | --- | --- |
| countries | id, name VARCHAR(100), iso2 CHAR(2), dial\_code VARCHAR(8) | `iso2` | index `name` |
| states | id, country\_id BIGINT UNSIGNED, name VARCHAR(100) | `(country_id, name)` | FK country\_id `CASCADE` |
| cities | id, state\_id BIGINT UNSIGNED, name VARCHAR(120) | none | index `(state_id, name)`; FK state\_id `CASCADE` |

These are seeded read-only from a bundled open dataset. There are no timestamps.

- **Relationships:** country hasMany states; state hasMany cities; visitors and bookings belongTo each.
- **Rate rule:** a country with `iso2 = 'IN'` means the `indian` rate.

### 3.3 Bookings and payments

#### bookings

| Column | Type | Null | Notes |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | no | PK |
| reference | CHAR(13) | no | `MHM-2MGU-JUVX` |
| visitor\_id | BIGINT UNSIGNED | no | FK visitors |
| visit\_date | DATE | no |  |
| status | VARCHAR(20) | no | `confirmed` \| `completed` \| `expired` \| `cancelled` |
| contact\_name | VARCHAR(120) | no | Snapshot from step 3 |
| contact\_email | VARCHAR(190) | no |  |
| contact\_mobile | VARCHAR(20) | no | Copied from the visitor |
| country\_id | BIGINT UNSIGNED | no | FK countries |
| state\_id | BIGINT UNSIGNED | yes | FK states (null for countries without states) |
| city\_id | BIGINT UNSIGNED | yes | FK cities |
| city\_name | VARCHAR(120) | no | Text copy for display, even if the geo data changes |
| garden\_total\_inr | INT UNSIGNED | no | "Garden & campus pass" subtotal |
| venues\_total\_inr | INT UNSIGNED | no | "Venue admissions" subtotal |
| total\_inr | INT UNSIGNED | no | Amount payable |
| cancelled\_at | TIMESTAMP | yes |  |
| created\_at, updated\_at | TIMESTAMP | yes | `created_at` = "Booked on" |

- **Unique:** `reference`.
- **Indexes:** `(visitor_id, visit_date)`, `(status, visit_date)`, `visit_date`, `created_at`, `contact_email`.
- **FKs:** `visitor_id` `RESTRICT` (visitors with bookings cannot be deleted); `country_id` `RESTRICT`; `state_id` and `city_id` `SET NULL`.
- **Relationships:** belongsTo visitor, belongsToMany venues (through `booking_venues`), hasMany booking\_items, hasMany tickets, hasOne payment, hasMany deliveries.

#### booking\_venues (pivot)

| Column | Type | Null | Notes |
| --- | --- | --- | --- |
| booking\_id | BIGINT UNSIGNED | no | FK bookings |
| venue\_id | BIGINT UNSIGNED | no | FK venues |

- **Primary key:** `(booking_id, venue_id)`.
- **Index:** `(venue_id, booking_id)` for "Venue demand" and the admin venue filter.
- **FKs:** `booking_id` `CASCADE`, `venue_id` `RESTRICT`.
- **Note:** the garden is always stored here too, so every query can treat venues the same way.

#### booking\_items (price snapshot)

| Column | Type | Null | Notes |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | no | PK |
| booking\_id | BIGINT UNSIGNED | no | FK bookings |
| ticket\_id | BIGINT UNSIGNED | no | FK tickets (the visitor this line prices) |
| venue\_id | BIGINT UNSIGNED | no | FK venues |
| category | VARCHAR(20) | no |  |
| nationality | VARCHAR(20) | no |  |
| unit\_price\_inr | INT UNSIGNED | no | Copied from `tariffs` at booking time |
| created\_at, updated\_at | TIMESTAMP | yes |  |

- **Unique:** `(ticket_id, venue_id)`.
- **Indexes:** `booking_id`, `venue_id`.
- **FKs:** `booking_id` and `ticket_id` `CASCADE`; `venue_id` `RESTRICT`.
- **Relationships:** belongsTo booking, ticket, venue.
- **Note:** the basket lines ("Heritage Library · adult ₹120 × 1") are these rows grouped by venue, category and nationality. The amount is always 1 per row, so there is no `qty` column.

#### payments

| Column | Type | Null | Notes |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | no | PK |
| booking\_id | BIGINT UNSIGNED | no | FK bookings |
| provider | VARCHAR(20) | no | `simulated` now; `razorpay` later |
| reference | VARCHAR(40) | no | `PAY-2GJHP9FVKB` or the gateway's id |
| amount\_inr | INT UNSIGNED | no |  |
| status | VARCHAR(20) | no | `paid` \| `refunded` \| `failed` |
| paid\_at | TIMESTAMP | yes |  |
| refunded\_at | TIMESTAMP | yes |  |
| created\_at, updated\_at | TIMESTAMP | yes |  |

- **Unique:** `booking_id` (one payment per booking); `(provider, reference)`.
- **FK:** `booking_id` `CASCADE`.
- **Relationship:** belongsTo booking.

#### deliveries

| Column | Type | Null | Notes |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | no | PK |
| booking\_id | BIGINT UNSIGNED | no | FK bookings |
| channel | VARCHAR(10) | no | `email` \| `sms` |
| recipient | VARCHAR(190) | no |  |
| status | VARCHAR(20) | no | `queued` \| `sent` \| `failed` |
| sent\_at | TIMESTAMP | yes | Shown as "2 Sept, 10:32 pm" |
| error | VARCHAR(255) | yes |  |
| created\_at, updated\_at | TIMESTAMP | yes |  |

- **Index:** `(booking_id, channel)`.
- **FK:** `booking_id` `CASCADE`.
- **Relationship:** belongsTo booking.

### 3.4 Tickets and scans

#### tickets

| Column | Type | Null | Notes |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | no | PK |
| booking\_id | BIGINT UNSIGNED | no | FK bookings |
| code | CHAR(14) | no | `MHM7LAFBN4BGP4`; shown grouped as `MHM 7LAF BN4B GP4` and encoded as Code 128 |
| short\_ref | VARCHAR(20) | no | `2MGU-JUVX-ESM` |
| position | TINYINT UNSIGNED | no | Visitor 1, 2, 3 in the booking |
| holder\_name | VARCHAR(120) | no |  |
| category | VARCHAR(20) | no |  |
| nationality | VARCHAR(20) | no |  |
| visit\_date | DATE | no | Copied from the booking for fast scanner and filter queries |
| status | VARCHAR(20) | no | `active` \| `partly_used` \| `fully_used` \| `cancelled` \| `expired` |
| created\_at, updated\_at | TIMESTAMP | yes |  |

- **Unique:** `code`, `short_ref`, `(booking_id, position)`.
- **Indexes:** `(visit_date, status)`, `holder_name`.
- **FK:** `booking_id` `CASCADE`.
- **Relationships:** belongsTo booking, hasMany ticket\_entitlements, hasMany ticket\_room\_visits, hasMany scan\_events, hasMany booking\_items.
- **Code alphabet:** `23456789ABCDEFGHJKLMNPQRSTUVWXYZ` (no 0, O, 1 or I). There are 11 random characters after `MHM`.

#### ticket\_entitlements

Each ticket has one row per venue on the booking, including the garden.

| Column | Type | Null | Notes |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | no | PK |
| ticket\_id | BIGINT UNSIGNED | no | FK tickets |
| venue\_id | BIGINT UNSIGNED | no | FK venues |
| state | VARCHAR(20) | no | `pending` \| `inside` \| `completed` |
| current\_room\_id | BIGINT UNSIGNED | yes | FK venue\_rooms; set while inside a library room |
| rooms\_completed | TINYINT UNSIGNED | no | Default 0; the "N of 6" counter |
| entered\_at | TIMESTAMP | yes | First entry ("In 10:34:47 pm") |
| exited\_at | TIMESTAMP | yes | Last exit ("Out 10:34:51 pm") |
| created\_at, updated\_at | TIMESTAMP | yes |  |

- **Unique:** `(ticket_id, venue_id)`.
- **Indexes:** `(venue_id, state)` for "Inside right now".
- **FKs:** `ticket_id` `CASCADE`; `venue_id` `RESTRICT`; `current_room_id` `SET NULL`.
- **Relationships:** belongsTo ticket, venue, currentRoom.

#### ticket\_room\_visits

| Column | Type | Null | Notes |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | no | PK |
| ticket\_id | BIGINT UNSIGNED | no | FK tickets |
| venue\_room\_id | BIGINT UNSIGNED | no | FK venue\_rooms |
| entered\_at | TIMESTAMP | no |  |
| exited\_at | TIMESTAMP | yes | null while inside |

- **Unique:** `(ticket_id, venue_room_id)`. The database itself enforces "each chamber once".
- **FKs:** `ticket_id` `CASCADE`; `venue_room_id` `RESTRICT`.
- **Relationships:** belongsTo ticket, room.

#### scan\_events (append-only audit log)

| Column | Type | Null | Notes |
| --- | --- | --- | --- |
| id | BIGINT UNSIGNED | no | PK |
| ticket\_id | BIGINT UNSIGNED | yes | null when the code is unknown |
| raw\_code | VARCHAR(40) | no | Exactly what was scanned |
| venue\_id | BIGINT UNSIGNED | no | FK venues |
| venue\_room\_id | BIGINT UNSIGNED | yes | FK venue\_rooms |
| direction | VARCHAR(10) | no | Resolved `entry` \| `exit` (never `auto`) |
| result | VARCHAR(10) | no | `allowed` \| `denied` |
| reason | VARCHAR(30) | yes | A `DenyReason` code; null when allowed |
| message | VARCHAR(255) | no | The human text shown on the scanner |
| user\_id | BIGINT UNSIGNED | no | FK users (scanned by) |
| gate\_id | BIGINT UNSIGNED | yes | FK gates |
| created\_at | TIMESTAMP | no | No `updated_at`; rows are never edited |

- **Indexes:** `(ticket_id, created_at)`, `(venue_id, created_at)`, `(result, created_at)`, `created_at`, `user_id`.
- **FKs:** `ticket_id` `SET NULL`; `venue_id` and `venue_room_id` `RESTRICT`; `user_id` `RESTRICT` (users are soft-deleted); `gate_id` `SET NULL`.
- **Relationships:** belongsTo ticket, venue, room, user (`scannedBy`), gate.

### 3.5 Laravel system tables

These come unchanged from the framework: `personal_access_tokens` (Sanctum), `jobs`, `job_batches`, `failed_jobs` (queue), `cache`, `cache_locks`, and `password_reset_tokens` (kept for a future staff password reset). The `sessions` table is not needed, because the API is stateless.

## 4. Database relationships

The centre of the model is a **ticket**: one per visitor, each with one entitlement per venue. A **booking** groups tickets and holds the money. A **scan event** records every gate decision against a ticket.

```mermaid
flowchart LR
  V[visitors] -->|1:N| B[bookings]
  B -->|1:N| T[tickets]
  B -->|1:1| P[payments]
  B -->|1:N| D[deliveries]
  B -->|N:M booking_venues| VE[venues]
  T -->|1:N| BI[booking_items]
  T -->|1:N| E[ticket_entitlements]
  T -->|1:N| RV[ticket_room_visits]
  T -->|1:N| S[scan_events]
  VE -->|1:N| R[venue_rooms]
  VE -->|1:N| TA[tariffs]
  E -->|N:1| VE
  RV -->|N:1| R
  U[users] -->|1:N| S
  U -->|N:M user_venue_access| VE
```

The diagram leaves out a few minor links: venue\_highlights (venue 1:N), gates (1:N users and scan\_events), and the geo tables (countries 1:N states 1:N cities, referenced by visitors and bookings).

### Delete behaviour

| When this is deleted | What happens | Why |
| --- | --- | --- |
| booking | tickets, items, payment, deliveries, booking\_venues cascade | Only happens in tests. Real bookings are cancelled, never deleted. |
| ticket | entitlements and room visits cascade; scan\_events keep the row with `ticket_id = NULL` | The audit log must survive |
| visitor | blocked (`RESTRICT`) if they have bookings | Protects financial records |
| user (staff) | soft delete only; the pivot rows cascade on a hard delete | "Their past scan records are kept" |
| venue | blocked if anything references it | Venues are switched off with `is_bookable`, never deleted |
| gate | users and scans set `gate_id = NULL` |  |

### Entitlement state machine

This diagram shows what the scanner changes on each allowed scan.

```mermaid
stateDiagram-v2
  [*] --> pending
  pending --> inside: entry allowed
  inside --> pending: library exit, rooms left
  inside --> completed: exit (single venue) or 6th room exit
  completed --> [*]
```

`tickets.status` is derived after every allowed scan:

- `active`: no entitlement has left `pending` yet.
- `partly_used`: at least one entitlement has been entered.
- `fully_used`: every scannable entitlement (not the garden) is `completed`.

`cancelled` and `expired` are set only by cancellation and by the expiry job.

## 5. API architecture

The API is REST over JSON under `/api/v1`. Responses use Laravel API Resources, so their shape is Laravel's standard `data` wrapper. Every error uses a single JSON shape.

### Conventions

| Topic | Rule |
| --- | --- |
| Base URL | `https://api.<domain>/api/v1` (production), `http://localhost:8000/api/v1` (dev) |
| Format | `Accept: application/json` on every request. Request bodies are JSON. |
| Naming | URLs in kebab-case, JSON keys in snake\_case. Dates are `YYYY-MM-DD`; timestamps are ISO 8601 with offset. |
| Money | Integer rupees with an `_inr` suffix (`"total_inr": 1150`). The frontend formats them. |
| Identifiers | Bookings by `reference`, tickets by `code`. Numeric `id` appears only in admin staff routes. |
| Auth header | `Authorization: Bearer <token>` |
| Single object | `{ "data": { ... } }` |
| Collection | `{ "data": [ ... ] }` |
| Paginated | `{ "data": [...], "links": {...}, "meta": { "current_page", "last_page", "per_page": 25, "total" } }` (Laravel's paginator resource) |
| Filters | Query string: `?search=&status=&venue=&date=&page=` |
| Sorting | Fixed per endpoint (newest first). No `sort` parameter until someone needs one. |
| Versioning | The `/v1` prefix. A breaking change means `/v2` routes next to the old ones. |
| Rate limits | Named limiters in `AppServiceProvider` (section 19). A 429 response includes `Retry-After`. |
| CORS | Only the frontend origin, from `config/cors.php`. |

### Error shape

```json
{
  "message": "The given data was invalid.",
  "code": "VALIDATION_FAILED",
  "errors": { "visitors.0.name": ["Enter the visitor's full name."] }
}
```

| HTTP | `code` | When |
| --- | --- | --- |
| 401 | `UNAUTHENTICATED` | Missing, expired or revoked token |
| 403 | `FORBIDDEN` | Wrong role, wrong token type, or not the owner |
| 404 | `NOT_FOUND` | Unknown route or model |
| 409 | Domain code, e.g. `CAPACITY_REACHED`, `BOOKING_NOT_CANCELLABLE` | A valid request the current state does not allow |
| 422 | `VALIDATION_FAILED`, or a domain code such as `OTP_INVALID` | Field errors in `errors` |
| 429 | `TOO_MANY_REQUESTS` | Rate limit hit |
| 500 | `SERVER_ERROR` | Anything unexpected. There is never a stack trace in production. |

### Scan decisions are not errors

A denied scan returns **HTTP 200** with `"result": "denied"`. The gate asked a question and got a valid answer. HTTP errors are kept for real problems such as a bad token or a missing venue.

### Request lifecycle

```mermaid
sequenceDiagram
  participant N as Nuxt (useApi)
  participant R as Route + middleware
  participant F as FormRequest
  participant C as Controller
  participant S as Service
  participant DB as MySQL
  N->>R: POST /api/v1/bookings (Bearer)
  R->>R: auth:sanctum, visitor, throttle
  R->>F: validate + authorize
  F->>C: validated() data
  C->>S: BookingService::create()
  S->>DB: transaction + row locks
  S-->>C: Booking model
  C-->>N: 201 BookingResource
```

## API reference, part 1: public and visitor

All paths below are relative to `/api/v1`. "Visitor" means a Sanctum token that belongs to a `Visitor` model. Every endpoint can also return 500 `SERVER_ERROR`, so that error is not repeated below.

### Public endpoints (no auth)

#### GET /venues

- **Params:** none.
- **Response 200:**

```json
{ "data": [ { "slug": "library", "name": "Heritage Library", "subtitle": "Six chambers of maritime memory",
  "description": "...", "duration_minutes": 90, "entry_rule": "rooms", "is_included": false, "is_bookable": true,
  "highlights": ["..."], "rooms": [ { "number": 1, "name": "Charts & cartography of the western coast" } ],
  "from_price_inr": { "indian": 120, "foreign": 600 } } ] }
```

- **Errors:** none.

#### GET /tariff

- **Params:** none.
- **Response 200:** `{ "data": { "updated_at": "...", "venues": [ { "slug": "garden", "name": "Garden & Campus Pass", "prices": { "indian": { "adult": 50, "child": 20, "senior": 30 }, "foreign": { "adult": 300, "child": 150, "senior": 200 } } } ] } }`
- **Errors:** none.

#### GET /settings

- **Response 200:** `{ "data": { "museum_name", "support_email", "support_phone", "address", "opens_at": "09:30", "closes_at": "18:00", "closing_weekday": 1, "advance_days": 60, "max_visitors": 10, "same_day_cutoff": "16:00" } }`
- **Errors:** none.

#### GET /geo/countries, /geo/states, /geo/cities

- **Params:**
  - `search` (optional, string, max 50).
  - States need `country_id` (required, exists).
  - Cities need `state_id` (required, exists).
  - Each call returns at most 50 rows.
- **Response 200:**
  - Countries: `{ "data": [ { "id": 101, "name": "India", "iso2": "IN", "dial_code": "+91" } ] }`.
  - States and cities: `{ "data": [ { "id", "name" } ] }`.
- **Errors:** 422 when the parent id is missing or unknown.

### Visitor authentication

#### POST /auth/otp (request a code)

- **Auth:** none. Throttle `otp-request`: 3 per mobile per 10 min, and 10 per IP per hour.
- **Body:** `{ "country_code": "+91", "mobile": "9876500001" }`
- **Validation:**
  - `country_code`: required, exists in `countries.dial_code`.
  - `mobile`: required, digits, 6–14 characters. Combined into E.164; Indian numbers must match `^[6-9]\d{9}$`.
- **Behaviour:** makes older unused codes for this number unusable, stores a new hash, and sends an SMS through `SmsSender`.
- **Response 200:** `{ "data": { "mobile": "+919876500001", "expires_in": 300, "resend_in": 45, "dev_code": "375130" } }`. `dev_code` appears only when `OTP_EXPOSE_IN_RESPONSE=true` (local only), which powers the "Development mode" callout.
- **Errors:** 422 `VALIDATION_FAILED`; 429 `OTP_COOLDOWN` (with `resend_in`); 429 `TOO_MANY_REQUESTS`.

#### POST /auth/otp/verify

- **Auth:** none. Throttle `otp-verify`: 10 per mobile per 10 min.
- **Body:** `{ "mobile": "+919876500001", "code": "375130" }`
- **Validation:** `mobile` is required in E.164 form. `code` is required, digits, exactly 6.
- **Behaviour:**
  - Loads the newest unconsumed, unexpired code for the number.
  - On a mismatch, `attempts_left` decreases by 1.
  - On a match: marks the code consumed, runs `firstOrCreate` on the visitor, updates `last_login_at`, and issues a token with the `visitor` ability that expires in 30 days.
- **Response 200:** `{ "data": { "token": "1|abc...", "visitor": VisitorResource, "is_new": false } }`
- **Errors:**
  - 422 `OTP_INVALID` with `attempts_left` ("Incorrect code. 4 attempt(s) left.").
  - 422 `OTP_EXPIRED`.
  - 422 `OTP_LOCKED` when attempts reach 0 (the visitor must request a new code).
  - 429.

#### POST /auth/logout

- **Auth:** visitor.
- **Body:** none.
- **Response:** 204. Deletes the current token.
- **Errors:** 401.

#### GET /me

- **Auth:** visitor.
- **Response 200:** `{ "data": { "mobile", "name", "first_name", "initials", "email", "country": {id,name,iso2}, "state": {id,name}|null, "city": {id,name}|null, "default_nationality" } }`. The frontend uses this to pre-fill step 3.
- **Errors:** 401.

### Booking

#### GET /booking-config

- **Auth:** visitor.
- **Response 200:** `{ "data": { "today": "2026-09-02", "min_date": "2026-09-02", "max_date": "2026-11-01", "closing_weekday": 1, "same_day_open": true, "max_visitors": 10, "venues": [ { "slug", "name", "is_bookable", "sold_out_dates": ["2026-09-06"] } ] }`
- **Note:** `same_day_open` is false after the cutoff. `sold_out_dates` lists days within the window where the venue has reached capacity.
- **Errors:** 401.

#### POST /bookings/quote

- **Auth:** visitor. Throttle 60 per minute.
- **Body:**

```json
{ "visit_date": "2026-09-02",
  "venues": ["library", "submarine", "lightshow"],
  "visitors": [ { "category": "adult", "nationality": "indian" }, { "category": "child", "nationality": "indian" } ] }
```

- **Validation:**
  - `visit_date`: nullable. When given, the same date rules as create apply.
  - `venues`: array; each item distinct, one of the bookable slugs (not `garden`).
  - `visitors`: required array, 1 to `max_visitors` items; each has `category` (enum) and `nationality` (enum).
  - Names are not needed.
- **Response 200:**

```json
{ "data": { "lines": [ { "venue": "garden", "label": "Garden & Campus Pass · adult", "category": "adult", "nationality": "indian", "unit_price_inr": 50, "qty": 1, "total_inr": 50 } ],
  "per_visitor_inr": [520, 260], "garden_total_inr": 70, "venues_total_inr": 780, "total_inr": 850 } }
```

- **Errors:** 401, 422.

#### POST /bookings (create)

- **Auth:** visitor. Throttle 10 per minute.
- **Double submits:** the frontend disables the confirm button while the request runs, and the transaction lock covers any race. No extra header is needed.
- **Body:**

```json
{ "visit_date": "2026-09-02",
  "venues": ["library", "submarine", "lightshow"],
  "visitors": [ { "name": "Arjun Mehta", "category": "adult", "nationality": "indian" } ],
  "contact": { "name": "Arjun Mehta", "email": "arjun.mehta@example.com", "country_id": 101, "state_id": 4008, "city_id": 133000, "city_name": null } }
```

- **Validation (`StoreBookingRequest`):**
  - `visit_date`: required, `Y-m-d`, today or later, within `advance_days`, not the `closing_weekday`; if today, the time must be before `same_day_cutoff`.
  - `venues`: array, distinct, bookable slugs, each `is_bookable`.
  - `visitors`: 1 to `max_visitors` items; `name` required, 2–120 characters; `category` and `nationality` enums.
  - `contact.name`: required, 2–120. `contact.email`: required, `email:rfc`, max 190.
  - `contact.country_id`: required, exists.
  - `contact.state_id`: required when the country has states; must belong to the country.
  - `contact.city_id` or `contact.city_name`: one is required; `city_id` must belong to the state.
  - No field carries a price. Any amount sent by the client is ignored.
- **Behaviour:** one database transaction.
  1. Lock the chosen venue rows and re-check capacity.
  2. Price everything through `PricingService`.
  3. Create the booking, the tickets (with codes), the entitlements and the items.
  4. Charge through `PaymentGateway`.
  5. Update the visitor's profile from `contact`.
  6. Queue the `SendBookingConfirmation` job.
- **Response 201:** `{ "data": BookingResource }` with its tickets.
- **Errors:**
  - 401.
  - 422 `VALIDATION_FAILED` (field errors such as `visit_date`: "Choose the day you want to visit.").
  - 409 `CAPACITY_REACHED` (with `venue`).
  - 409 `VENUE_UNAVAILABLE`.
  - 402 `PAYMENT_FAILED` (real gateway only).
  - 429.

#### GET /bookings (wallet)

- **Auth:** visitor.
- **Params:** `scope` = `upcoming` (default: confirmed with `visit_date` ≥ today) or `history` (past, completed, expired, cancelled).
- **Response 200:** `{ "data": [ BookingSummaryResource ], "meta": { "counts": { "upcoming": 4, "live_tickets": 6, "history": 0 } } }`. Up to 100 rows; no pagination for visitors.
- **Errors:** 401, 422 (bad scope).

#### GET /bookings/{reference}

- **Auth:** visitor, owner only (`BookingPolicy@view`).
- **Response 200:** `{ "data": BookingResource }`, including tickets, lines, subtotals, payment and deliveries.
- **Errors:** 401; 404 (also returned for another visitor's booking, so references cannot be probed).

#### POST /bookings/{reference}/cancel

- **Auth:** visitor, owner only.
- **Body:** none.
- **Rule:** allowed only when the status is `confirmed`, `visit_date` ≥ today, and no ticket has any scan.
- **Behaviour:** sets the booking to `cancelled`, all tickets to `cancelled`, and the payment to `refunded` (simulated).
- **Response 200:** `{ "data": BookingResource }`
- **Errors:** 401, 404, 409 `BOOKING_NOT_CANCELLABLE` (with a reason: `ALREADY_USED`, `PAST_DATE` or `ALREADY_CANCELLED`).

#### GET /tickets

- **Auth:** visitor.
- **Params:** `live=1` returns tickets with status `active` or `partly_used` and `visit_date` ≥ today.
- **Response 200:** `{ "data": [ TicketResource ] }`
- **Errors:** 401.

#### GET /tickets/{code}

- **Auth:** visitor, owner of the ticket's booking.
- **Response 200:** `{ "data": TicketResource + { "history": [ { "direction": "entry", "venue": "library", "room": 1, "label": "Entered Heritage Library · room 1", "at": "..." } ], "availability": [ { "venue": "library", "label": "6 rooms left" } ] } }`. History holds allowed scans only, oldest first.
- **Errors:** 401, 404.

## API reference, part 2: staff, scanner and admin

"Staff" means a Sanctum token that belongs to an active `User`. A deactivated user gets 401 on every call, because their tokens are deleted when they are deactivated.

### Staff authentication

#### POST /staff/login

- **Auth:** none. Throttle `staff-login`: 5 per email+IP per minute, and 20 per IP per hour.
- **Body:** `{ "email": "scanner@museum.local", "password": "Scan@123" }`
- **Validation:** `email` required, email format, max 190. `password` required, string, max 100.
- **Behaviour:** uses `Hash::check`. A missing user, wrong password and inactive account all return the same error. Sets `last_login_at`. Issues a token with ability `staff:<role>`, expiring in 12 hours.
- **Response 200:** `{ "data": { "token": "...", "user": StaffUserResource, "home": "/scanner" } }`. `home` is `/admin` for admin and superadmin.
- **Errors:** 422 `INVALID_CREDENTIALS` ("Incorrect e-mail or password"), 429.

#### POST /staff/logout

- **Auth:** staff. Returns 204 and deletes the current token.
- **Errors:** 401.

#### GET /staff/me

- **Auth:** staff.
- **Response 200:** `{ "data": { "id", "name", "email", "role", "initials", "gate": { "code": "GATE-VL1W", "name": "Main gate" } | null, "venues": [ { "slug": "library", "name": "Heritage Library", "entry_rule": "rooms", "rooms": [1,2,3,4,5,6] } ] } }`
- **Note:** `venues` holds only the scannable venues this user may use, never the garden. The scanner builds its venue and room chips from it.
- **Errors:** 401.

### Scanner

#### POST /staff/scans

- **Auth:** staff, any role. Throttle 120 per minute per user.
- **Body:** `{ "code": "MHM7LAFBN4BGP4", "venue": "library", "room": 1, "direction": "auto" }`
- **Validation:**
  - `code`: required, string, max 40. Spaces are removed and letters upper-cased before lookup.
  - `venue`: required, one of the user's allowed venue slugs.
  - `room`: required when the venue's `entry_rule` is `rooms`; integer that exists in `venue_rooms` for that venue.
  - `direction`: required, `auto` | `entry` | `exit`.
- **Behaviour:** `ScanDecisionService::decide()` runs inside a transaction with `lockForUpdate` on the ticket. Checks run in this order:
  1. Not found.
  2. Cancelled.
  3. Expired.
  4. Wrong date.
  5. Venue not booked.
  6. Direction resolved (auto).
  7. Venue and room rules.
  8. A `scan_events` row is always written, whether allowed or denied.
- **Response 200:**

```json
{ "data": { "result": "denied", "direction": "entry", "reason": "INSIDE_ANOTHER_ROOM",
  "title": "Still inside another room", "message": "Still marked inside room 1. Scan the exit there first.",
  "hint": "Scan them out of that room first.", "scanned_at": "...", "code_display": "MHM 7LAF BN4B GP4",
  "ticket": { "holder_name": "Sofia Rossi", "category": "senior", "nationality": "indian", "short_ref": "2MGU-JUVX-ESM",
    "library": { "visited": 0, "total": 6, "rooms": [ { "number": 1, "state": "inside" } ] } | null,
    "this_venue": { "state": "pending" },
    "access": [ { "venue": "library", "label": "Heritage Library 0/6" }, { "venue": "submarine", "label": "Submarine Walkthrough" } ] } | null } }
```

- **Errors:**
  - 401.
  - 403 `GATE_NOT_ALLOWED` (the venue is outside the user's access).
  - 422 `VALIDATION_FAILED` (for example a missing room).
  - 429.
  - Denials are **not** errors (section 5).

### Admin (role admin or superadmin)

Every list is paginated with 25 rows per page and accepts `page`. Every endpoint can return 401 or 403.

#### GET /admin/overview

- **Params:** none. "Today" is the museum's local date.
- **Response 200:**

```json
{ "data": { "date": "2026-09-02",
  "kpis": { "bookings_today": 5, "tickets_today": 10, "revenue_today_inr": 11400, "revenue_all_time_inr": 17430,
            "scans_today": 30, "inside_now": 0, "upcoming_bookings": 8 },
  "revenue_14d": [ { "date": "2026-08-20", "total_inr": 0 } ],
  "visitor_mix": { "adult": 11, "child": 9, "senior": 9, "indian": 17, "foreign": 12 },
  "venue_demand": [ { "venue": "library", "bookings": 7 } ],
  "gate_activity_14d": [ { "date": "...", "allowed": 18, "denied": 12 } ],
  "ticket_states": { "cancelled": 1, "active": 24, "partly_used": 1, "expired": 3, "fully_used": 1 },
  "latest_bookings": [ BookingSummaryResource ], "latest_scans": [ ScanEventResource ] } }
```

- **Note:** the latest lists hold 8 items each.

#### POST /admin/expiry-sweep

- **Body:** none. Runs the same code as the `tickets:expire` command.
- **Response 200:** `{ "data": { "tickets_expired": 3, "bookings_expired": 1, "bookings_completed": 2 } }`

#### GET /admin/bookings

- **Params:**
  - `search`: max 100. Matches reference, contact name, e-mail, visitor mobile, or ticket code.
  - `status`: a `BookingStatus` value.
  - `venue`: a slug.
- **Response 200:** paginated `BookingSummaryResource` (reference, created\_at, visitor name and e-mail, visit\_date, venues\[\], guests, total\_inr, status).
- **Errors:** 422 on a bad enum.

#### GET /admin/bookings/{reference}

- **Response 200:** `BookingResource` plus `payment` (reference, status) and `deliveries[]` (channel, status, sent\_at).
- **Errors:** 404.

#### GET /admin/tickets

- **Params:** `search` (code, short\_ref or holder name), `date` (Y-m-d), `status` (`TicketStatus`), `venue` (slug).
- **Response 200:** paginated `TicketSummaryResource` (code\_display, short\_ref, holder\_name, category, nationality, visit\_date, venues\[\], library { visited, total } | null, status).

#### GET /admin/scans

- **Params:** `venue` (slug), `result` (`allowed` | `denied`), `date` (optional).
- **Response 200:** paginated `ScanEventResource` plus `meta.summary: { "on_page": 25, "allowed": 18, "denied": 7 }`.
- **ScanEventResource fields:** result, holder\_name, code\_display, venue, room, direction, message, reason, reason\_label, scanned\_by { name, gate\_code }, created\_at.

#### GET /admin/visitors

- **Params:** `search` (name, e-mail, mobile, city or country).
- **Response 200:** paginated rows of name, initials, email, mobile, from ("Mumbai, Maharashtra, India"), rate, bookings\_count, lifetime\_value\_inr and joined\_at. `lifetime_value_inr` sums bookings that are not cancelled; it comes from `withSum`.

### Super admin only

These endpoints return 403 `FORBIDDEN` for the admin role.

#### GET /admin/tariff

- **Response 200:** the same shape as the public `/tariff`, plus `updated_at`, `updated_by` { name } and `rule_count: 24`.

#### PUT /admin/tariff

- **Body:** `{ "prices": [ { "venue": "garden", "category": "adult", "nationality": "indian", "price_inr": 75 } ] }`. It holds only the changed rows.
- **Validation:**
  - `prices`: required array, 1–24 items.
  - Each item: `venue` is a valid slug; `category` and `nationality` are enums; `price_inr` is required, an integer, 0–100000.
  - No duplicate venue+category+nationality combinations.
- **Behaviour:** updates the rows and sets `updated_by`. Existing bookings are not affected, because they keep their `booking_items` snapshot. The tariff cache is cleared.
- **Response 200:** `{ "data": <tariff>, "meta": { "changed": 1 } }`
- **Errors:** 422.

#### GET /admin/staff

- **Response 200:** `{ "data": [ StaffUserResource ] }`. The fields are id, name, email, initials, role, is\_active, venues\[\] (empty = all), last\_login\_at and is\_self. Not paginated.

#### POST /admin/staff

- **Body:** `{ "name": "Gate Scanner - Light Show", "email": "lightshow.gate@museum.local", "password": "******", "role": "scanner", "venues": ["lightshow"] }`
- **Validation:**
  - `name`: required, 2–120.
  - `email`: required, email, max 190, unique among users (soft-deleted ones included).
  - `password`: required, min 6, max 100. The video shows 6; we may raise it to 8.
  - `role`: required, enum.
  - `venues`: array; each item a scannable slug.
- **Response 201:** `StaffUserResource`.
- **Errors:** 422.

#### PATCH /admin/staff/{user}

- **Body (every field optional):** `name`, `email`, `password`, `role`, `venues`, `is_active`.
- **Validation:** the same rules as create, with `sometimes`. The email must be unique, ignoring this user.
- **Rules:** super admins cannot change their own role or deactivate themselves. Deactivating deletes all the user's tokens.
- **Response 200:** `StaffUserResource`.
- **Errors:** 404, 409 `CANNOT_MODIFY_SELF`, 422.

#### DELETE /admin/staff/{user}

- **Behaviour:** soft delete; tokens are deleted.
- **Response:** 204.
- **Errors:** 404, 409 `CANNOT_MODIFY_SELF`.

#### GET /admin/settings

- **Response 200:** `{ "data": { "identity": { museum_name, support_email, support_phone, address }, "hours": { opens_at, closes_at, closing_weekday }, "rules": { advance_days, max_visitors, same_day_cutoff }, "venues": [ { "slug", "name", "is_bookable", "daily_capacity" } ] } }`

#### PUT /admin/settings

- **Body:** the same shape as the GET response.
- **Validation:**
  - `museum_name`: required, max 120.
  - `support_email`: required, email.
  - `support_phone`: required, max 30.
  - `address`: max 255.
  - `opens_at` and `closes_at`: required, `H:i`, and `closes_at` must be after `opens_at`.
  - `closing_weekday`: nullable, 1–7.
  - `advance_days`: required, integer, 1–365.
  - `max_visitors`: required, integer, 1–50.
  - `same_day_cutoff`: required, `H:i`.
  - `venues.*.slug`: exists and is not the garden. `venues.*.is_bookable`: boolean. `venues.*.daily_capacity`: nullable, integer, 1–100000.
- **Response 200:** the new settings. The settings cache is cleared.
- **Errors:** 422.

## 6. Authentication architecture

One mechanism, Sanctum personal access tokens, serves two kinds of account. `Visitor` and `User` both use the `HasApiTokens` trait. The `personal_access_tokens.tokenable_type` column records which kind a token belongs to. Two small middleware classes check that type, so a visitor token can never open a staff route, and the reverse.

### Visitor sign-in (passwordless)

```mermaid
sequenceDiagram
  participant B as Browser
  participant A as API
  participant SMS as SmsSender
  B->>A: POST /auth/otp {+91, 9876500001}
  A->>A: throttle, hash 6-digit code, expires +5 min
  A->>SMS: "Your code is 375130"
  A-->>B: 200 {resend_in: 45, dev_code?}
  B->>A: POST /auth/otp/verify {mobile, code}
  A->>A: check hash, attempts_left, expiry
  A->>A: firstOrCreate Visitor, createToken('visitor')
  A-->>B: 200 {token, visitor}
  B->>B: store token in cookie mhm_visitor
```

| Rule | Value |
| --- | --- |
| Code | 6 digits from `random_int`, stored with `Hash::make` |
| Lifetime | 5 minutes |
| Attempts | 5 per code, then the code is locked |
| Resend cooldown | 45 s (the video counts down from about 00:45) |
| Token ability | `visitor` |
| Token expiry | 30 days (`expires_at` set on create) |
| Dev mode | `OTP_EXPOSE_IN_RESPONSE=true` returns `dev_code`. It must be false in production, and a boot check refuses to start if it is true when `APP_ENV=production`. |

### Staff sign-in

- E-mail and bcrypt password, checked with `Hash::check`.
- The token has ability `staff:<role>` and expires after 12 hours (one shift).
- The error is the same for a wrong e-mail, wrong password, and inactive account.
- Deactivating, deleting, or changing a user's role deletes their tokens at once.

### Roles and permissions

| Capability | scanner | admin | superadmin |
| --- | --- | --- | --- |
| Scanner console + `POST /staff/scans` | yes (own venues) | yes (all venues) | yes (all venues) |
| Overview, bookings, tickets, scan log, visitors | no | yes | yes |
| Expiry sweep | no | yes | yes |
| Pricing, staff, settings | no | no | yes |

- **Venue access:** `user_venue_access` applies only to scanners. Admin and superadmin always get every venue.
- **Checks:** route middleware `staff:admin,superadmin` guards a whole route group. `EnsureStaffRole` reads the role from the database user, not from the token, so a role change takes effect on the next request.
- **Ownership:** visitor bookings and tickets are resolved through `$request->user()->bookings()`, so other visitors' records are never loaded. `BookingPolicy` and `TicketPolicy` add a second check.

### Token storage on the frontend

- Visitor and staff tokens go in two separate cookies, `mhm_visitor` and `mhm_staff`. They are set through Nuxt `useCookie` with `secure`, `sameSite: 'lax'` and a `maxAge` that matches the token's expiry.
- The cookies cannot be `httpOnly`, because the client-side app reads them. We accept this trade-off to keep things simple. XSS is mitigated by a strict CSP (section 19), short staff token lifetimes, and Vue's default escaping. Moving to Sanctum's cookie-based SPA sessions later would need no schema change.
- On a 401 response, `useApi` clears the matching cookie and redirects to `/sign-in` or `/staff-login` with a `redirect` parameter.

## 7. Frontend state management

Most data lives in the page that shows it and is loaded with `useAsyncData` or `useFetch`. Pinia holds only state that crosses pages: the two sessions, the booking wizard, and public settings. There is no global cache of bookings or tickets; the page reloads them when it opens.

| Store | State | Persisted where | Used by |
| --- | --- | --- | --- |
| `visitorAuth` | `token`, `visitor` | Cookie `mhm_visitor` (token); `visitor` is refetched from `/me` | Header, visitor middleware, wizard step 3 pre-fill |
| `staffAuth` | `token`, `user` (role, gate, venues) | Cookie `mhm_staff`; user from `/staff/me` | Staff middleware, sidebar, scanner chips |
| `booking` | `step`, `visitDate`, `venues[]`, `visitors[]`, `contact`, `quote`, `submitting` | `sessionStorage` (survives a refresh, cleared on success or sign-out) | `/book` and its step components |
| `siteSettings` | Public settings | Loaded once on the server, shared through the Nuxt payload | Footer, hours pill, date picker |

What stays **local** instead of in a store:

- **Admin filters:** kept in the URL query (`?status=cancelled&page=2`), so links and the back button work. `useRoute().query` feeds the `useFetch` key.
- **Pricing editor:** a local `draft` copy of the tariff compared with the original. The "N unsaved change" pill is `computed`.
- **Scanner:** the venue, direction and room selection and the session list live in the page's `ref`s. The session list stays in memory, and "Clear" empties it.
- **Toasts and confirm dialogs:** a small `useState` queue inside `useToast` and `useConfirm`. They do not need Pinia.

### Wizard quote flow

Whenever `visitDate`, `venues` or the visitors' category and nationality change, the store calls `POST /bookings/quote`. It waits 250 ms after the last change and cancels any request still running. The basket shows the server's lines only; the browser never adds up prices itself. Each step validates on the client before "Continue" (the same rules as the FormRequest). Server 422 errors map back onto the fields, and the wizard jumps to the step that owns the failing field.

## 8. API service layer

The service layer is one composable, `useApi`, and one plain file of endpoint functions per area. There are no classes, interceptors or generated clients.

```ts
// app/composables/useApi.ts (sketch)
export function useApi() {
  const config = useRuntimeConfig()
  const visitor = useCookie('mhm_visitor')
  const staff = useCookie('mhm_staff')

  return $fetch.create({
    baseURL: import.meta.server ? config.apiBaseServer || config.public.apiBase : config.public.apiBase,
    headers: { Accept: 'application/json' },
    onRequest({ request, options }) {
      const path = String(request)
      const token = path.startsWith('/staff') || path.startsWith('/admin') ? staff.value : visitor.value
      if (token) options.headers.set('Authorization', `Bearer ${token}`)
    },
    onResponseError({ response }) {
      if (response.status === 401) handleUnauthenticated(response) // clear cookie, redirect
      // 422 is left to the caller (form errors); 403/409/429/5xx show a toast via useToast()
    },
  })
}
```

```ts
// app/utils/api/bookings.ts (one file per area: venues, auth, bookings, tickets, staff, admin)
export const bookingsApi = {
  config: () => useApi()<{ data: BookingConfig }>('/booking-config'),
  quote: (body: QuoteInput) => useApi()<{ data: Quote }>('/bookings/quote', { method: 'POST', body }),
  create: (body: BookingInput) => useApi()<{ data: Booking }>('/bookings', { method: 'POST', body }),
  list: (scope: 'upcoming' | 'history') => useApi()<WalletResponse>('/bookings', { query: { scope } }),
  cancel: (ref: string) => useApi()<{ data: Booking }>(`/bookings/${ref}/cancel`, { method: 'POST' }),
}
```

- **Calling from pages:** `const { data, status, refresh } = await useAsyncData('wallet-upcoming', () => bookingsApi.list('upcoming'))`. `status` drives the loading states ("Fetching your tickets…").
- **Types:** `app/types/api.ts` holds one interface per Laravel Resource (for example `Booking`, `Ticket`, `ScanDecision`). They are written by hand and kept next to the resource list in section 13.
- **Form errors:** `useFormErrors()` turns `error.data.errors` (`visitors.0.name`) into a reactive map the `UiFormField` components read.
- **SSR:** public pages call the same functions on the server. `apiBaseServer` lets the Nuxt server reach Laravel over the internal network.

## 9. Laravel controllers

Controllers stay thin. Each method takes a FormRequest, calls at most one service method (or a simple Eloquent query), and returns a Resource. Reads that are simple filtered queries stay in the controller, with no service.

| Controller | Methods | Uses |
| --- | --- | --- |
| Public\\VenueController | index | Eloquent + `VenueResource` |
| Public\\TariffController | index | `PricingService::grid()` |
| Public\\SettingController | show | `Setting::all()` (cached) |
| Public\\GeoController | countries, states, cities | Eloquent with `search` and `limit(50)` |
| Visitor\\OtpController | request, verify, logout | `OtpService` |
| Visitor\\ProfileController | show | — |
| Visitor\\BookingConfigController | show | `BookingService::config()` |
| Visitor\\QuoteController | store | `PricingService::quote()` |
| Visitor\\BookingController | index, store, show, cancel | `BookingService::create()`, `cancel()` |
| Visitor\\TicketController | index, show | Eloquent + `TicketResource` |
| Staff\\AuthController | login, logout, me | Inline (`Hash::check`, `createToken`) |
| Staff\\ScanController | store | `ScanDecisionService::decide()` |
| Admin\\OverviewController | show | `DashboardService::overview()` |
| Admin\\BookingController | index, show | Eloquent filters (`when()` chains) |
| Admin\\TicketController | index | Eloquent filters |
| Admin\\ScanLogController | index | Eloquent filters |
| Admin\\VisitorController | index | Eloquent `withCount`, `withSum` |
| Admin\\ExpirySweepController | store (invokable) | `ExpiryService::run()` |
| Admin\\TariffController | show, update | `PricingService::grid()`, `update()` |
| Admin\\StaffController | index, store, update, destroy | Eloquent + `sync()` on venues |
| Admin\\SettingController | show, update | `Setting::put()` + venue updates in one transaction |

## 10. Laravel services

There are seven plain PHP classes in `app/Services`, resolved through constructor injection. None of them needs an interface. Only SMS and payment have interfaces, because their drivers really do change.

| Service | Public methods | Responsibility |
| --- | --- | --- |
| `OtpService` | `send(string $mobile, ?string $ip): OtpCode`, `verify(string $mobile, string $code): Visitor` | Generate, hash, cooldown, attempts, expiry. Throws `DomainException` with codes `OTP_INVALID`, `OTP_EXPIRED`, `OTP_LOCKED`, `OTP_COOLDOWN`. |
| `PricingService` | `grid(): array`, `quote(array $venues, array $visitors): Quote`, `update(array $prices, User $by): int` | The only code that reads `tariffs`. Always adds the garden. `Quote` is a small readonly class with `lines`, `perVisitor`, `gardenTotal`, `venuesTotal`, `total`. |
| `BookingService` | `config(): array`, `validateDate(Carbon $d): void`, `create(Visitor $v, array $data): Booking`, `cancel(Booking $b): Booking` | Date rules, capacity with `lockForUpdate`, creation of the booking, tickets, entitlements and items, payment charge, job dispatch, cancellation rules. |
| `CodeGenerator` | `bookingReference(): string`, `ticketCode(): string`, `ticketShortRef(Booking, int $pos): string` | Random codes from the safe alphabet, retried on a unique collision |
| `ScanDecisionService` | `decide(User $staff, string $code, Venue $venue, ?int $room, ScanDirection $dir): ScanDecision` | The whole gate state machine. Writes `scan_events`, updates the entitlement, room visit and ticket status, and returns `ScanDecision` (a readonly class). |
| `DashboardService` | `overview(Carbon $today): array` | Aggregate queries for KPIs and chart series (14 days, gaps filled with zeros) |
| `ExpiryService` | `run(Carbon $today): array` | Past visit dates: unused tickets become `expired`; bookings become `completed` if any ticket was used, otherwise `expired`. Used by both the command and the admin button. |

### ScanDecisionService rule order

1. Normalise the code (remove spaces, upper-case). If there is no ticket: deny `NOT_FOUND`.
2. Ticket `cancelled`: deny `CANCELLED`. Ticket `expired`, or its date is before today: deny `EXPIRED`. Its date is after today: deny `WRONG_DATE`.
3. No entitlement for this venue: deny `VENUE_NOT_BOOKED`.
4. Resolve `auto`:
   - Rooms venue: exit if the entitlement is `inside` and `current_room` equals the selected room, otherwise entry.
   - Single venue: exit if `inside`, otherwise entry.
5. **Entry.**
   - Deny `INSIDE_ANOTHER_VENUE` if another entitlement is `inside`.
   - Deny `VENUE_COMPLETED` if this one is `completed`.
   - Rooms venue: deny `ALREADY_INSIDE` if already in this room; deny `INSIDE_ANOTHER_ROOM` if in a different room; deny `ROOM_ALREADY_USED` if a room visit already exists.
   - Single venue: deny `ALREADY_INSIDE` if already `inside`.
   - Otherwise allow and record the entry.
6. **Exit.**
   - Deny `NOT_INSIDE` if not `inside` (rooms venue: not inside this room; a `completed` venue also gives `VENUE_COMPLETED`).
   - Otherwise allow, close the visit, and increment `rooms_completed`. The entitlement becomes `completed` when all rooms are done, or when a single venue is exited.
7. Recompute `tickets.status`. Write the `scan_events` row in the same transaction.

## 11. Laravel models

Every model uses `$fillable` (no `$guarded = []`), casts enums, and has `Model::shouldBeStrict()` enabled outside production.

| Model | Casts | Relationships | Notes |
| --- | --- | --- | --- |
| `Visitor` | `default_nationality` → Nationality, `last_login_at` → datetime | bookings, country, state, city | `HasApiTokens`. Accessors `first_name`, `initials`. |
| `OtpCode` | `expires_at`, `consumed_at` → datetime | — | `Prunable` (older than 24 h). Scope `active()`. |
| `User` | `role` → StaffRole, `is_active` → bool, `password` → hashed | gate, venues (belongsToMany `user_venue_access`), scanEvents | `HasApiTokens`, `SoftDeletes`. `allowedVenues()` returns all scannable venues when the pivot is empty or the role is not scanner. |
| `Gate` | — | users, scanEvents |  |
| `Venue` | `entry_rule` → EntryRule, bools | rooms, highlights, tariffs, users, bookings, entitlements | Route key `slug`. Scope `scannable()` (not garden). |
| `VenueRoom` | — | venue, visits |  |
| `VenueHighlight` | — | venue |  |
| `Tariff` | `category`, `nationality` → enums | venue, updatedBy |  |
| `Setting` | `value` → json | — | `$primaryKey = 'key'`, `$incrementing = false`. Static `get($key)` / `put(array)` with cache. |
| `Country`, `State`, `City` | — | states / cities / country, state | `$timestamps = false` |
| `Booking` | `status` → BookingStatus, `visit_date` → date, `cancelled_at` → datetime | visitor, venues, items, tickets, payment, deliveries, country, state, city | Route key `reference`. Scopes `upcoming()`, `history()`, `search($q)`. |
| `BookingItem` | enums | booking, ticket, venue |  |
| `Payment` | `paid_at`, `refunded_at` → datetime | booking |  |
| `Delivery` | `sent_at` → datetime | booking |  |
| `Ticket` | `status` → TicketStatus, `visit_date` → date, enums | booking, entitlements, roomVisits, scanEvents, items | Route key `code`. Accessor `code_display` ("MHM 7LAF BN4B GP4"). `refreshStatus()`. |
| `TicketEntitlement` | `state` → EntitlementState, datetimes | ticket, venue, currentRoom |  |
| `TicketRoomVisit` | datetimes | ticket, room | `$timestamps = false` |
| `ScanEvent` | `direction`, `result`, `reason` → enums | ticket, venue, room, scannedBy (User, `withTrashed`), gate | `const UPDATED_AT = null` |

## 12. Form requests and validation

Every write endpoint, and every list with filters, has its own FormRequest. The rules are the ones given in the API reference. Custom messages match the wording in the video, so the frontend can show them as they arrive.

| FormRequest | Endpoint | Notable rules |
| --- | --- | --- |
| `Visitor\RequestOtpRequest` | POST /auth/otp | `prepareForValidation()` builds E.164 `mobile` from the dial code and number. Indian numbers must match the regex. |
| `Visitor\VerifyOtpRequest` | POST /auth/otp/verify | `code` is `digits:6` |
| `Visitor\QuoteRequest` | POST /bookings/quote | Venue slugs use `Rule::in(Venue::scannable()->pluck('slug'))`. The visitor count uses the `max_visitors` setting. |
| `Visitor\StoreBookingRequest` | POST /bookings | Extends `QuoteRequest`. Adds names and contact. `after()` hook calls `BookingService::validateDate()` and the country/state/city ownership checks. |
| `Visitor\WalletRequest` | GET /bookings | `scope` in upcoming \| history |
| `Public\GeoRequest` | GET /geo/\* | Parent id exists |
| `Staff\LoginRequest` | POST /staff/login | Email and password only |
| `Staff\ScanRequest` | POST /staff/scans | `venue` must be in `$this->user()->allowedVenues()`, otherwise `authorize()` throws an ApiException, so the API answers 403 `GATE_NOT_ALLOWED`. `room` uses `required_if` for a rooms venue. |
| `Admin\BookingIndexRequest` | GET /admin/bookings | `search`, `status` (`Rule::enum`), `venue` |
| `Admin\TicketIndexRequest` | GET /admin/tickets | `search`, `date`, `status`, `venue` |
| `Admin\ScanIndexRequest` | GET /admin/scans | `venue`, `result`, `date` |
| `Admin\VisitorIndexRequest` | GET /admin/visitors | `search` |
| `Admin\UpdateTariffRequest` | PUT /admin/tariff | `after()` rejects duplicate combinations |
| `Admin\StoreStaffRequest` | POST /admin/staff | `Rule::unique('users')` (soft-deleted rows included) |
| `Admin\UpdateStaffRequest` | PATCH /admin/staff/{user} | `sometimes` rules; `unique()->ignore($user)` |
| `Admin\UpdateSettingsRequest` | PUT /admin/settings | `closes_at` uses `after:opens_at`; the garden cannot be switched off |

**Shared rule classes** (in `app/Rules`, only the ones used more than once):

- `VisitDate`: window, closing day and same-day cutoff. Its message is "Choose the day you want to visit."
- `IndianMobile`.

All other rules use Laravel's built-in rules.

**Messages** live in each FormRequest's `messages()`, for example:

- `visitors.*.name.required` → "Enter the visitor's full name."
- `contact.state_id.required` → "Enter your state or region."
- `contact.city_id.required_without` → "Enter your city."

## 13. API resources

The resources live in `app/Http/Resources`. Each list below names the fields it exposes. Resources never expose numeric ids to visitors, `code_hash`, `password`, or token data.

| Resource | Fields | Used by |
| --- | --- | --- |
| `VenueResource` | slug, name, subtitle, description, duration\_minutes, entry\_rule, is\_included, is\_bookable, highlights\[\], rooms\[\], from\_price\_inr | Public venues, booking config |
| `VisitorResource` | mobile, name, first\_name, initials, email, country, state, city, default\_nationality | /me, OTP verify |
| `AdminVisitorResource` | + id, from, rate, bookings\_count, lifetime\_value\_inr, joined\_at | Admin visitors |
| `BookingSummaryResource` | reference, visit\_date, status, venues\[\], guests, total\_inr, created\_at, holder\_names\[\], visitor {name, email} (admin only, via `when()`) | Wallet, admin list, latest bookings |
| `BookingResource` | the summary fields + contact{}, lines\[\], garden\_total\_inr, venues\_total\_inr, tickets\[\], payment{reference, status, paid\_at}, deliveries\[\], can\_cancel | Confirmation, admin detail |
| `TicketResource` | code, code\_display, short\_ref, booking\_reference, holder\_name, category, nationality, visit\_date, status, entitlements\[\] | Confirmation, wallet, ticket detail |
| `EntitlementResource` | venue (slug, name), state, entered\_at, exited\_at, rooms\[\] {number, state: done \| inside \| open} (library only), rooms\_completed | Inside TicketResource |
| `TicketSummaryResource` | code\_display, short\_ref, holder\_name, category, nationality, visit\_date, venues\[\], library{visited,total}, status | Admin tickets |
| `ScanDecisionResource` | result, direction, reason, title, message, hint, scanned\_at, code\_display, ticket{} | Scanner |
| `ScanEventResource` | result, holder\_name, code\_display, venue, room, direction, message, reason, reason\_label, scanned\_by{name, gate\_code}, created\_at | Ticket history, admin scans, latest scans |
| `StaffUserResource` | id, name, email, initials, role, is\_active, venues\[\], gate, last\_login\_at, is\_self | Staff login, /staff/me, admin staff |
| `TariffResource` | venues\[\] with prices by nationality and category, updated\_at, updated\_by | Public tariff, admin tariff |
| `SettingsResource` | the grouped shape from GET /admin/settings (the public variant omits venues) | Public and admin settings |

- **Wrapping:** resources keep Laravel's default `data` wrapper. Paginated lists use `Resource::collection($paginator)`, which adds `links` and `meta`.
- **Loading related data:** controllers eager-load (`with([...])`) exactly what the resource reads. Strict mode then reports any lazy load during development.

## 14. Middleware

| Middleware | Alias | Does |
| --- | --- | --- |
| Sanctum `auth:sanctum` | built in | Resolves the bearer token and rejects expired tokens |
| `EnsureVisitor` | `visitor` | 403 unless `$request->user() instanceof Visitor` |
| `EnsureStaffRole` | `staff` / `staff:admin,superadmin` | 403 unless the user is a `User`, `is_active`, and (when roles are given) `role` is in the list |
| `throttle:<name>` | built in | Named limiters: `otp-request`, `otp-verify`, `staff-login`, `scans`, `api` (60/min default) |
| `HandleCors` | built in | Allowed origin from `FRONTEND_URL` |
| `SetSecurityHeaders` | global (API) | `X-Content-Type-Options: nosniff`, `Referrer-Policy: no-referrer`, `X-Frame-Options: DENY` |

All middleware is registered in `bootstrap/app.php` with `$middleware->alias([...])`. No other custom middleware is planned.

On the Nuxt side, route middleware is covered in section 1: `visitor`, `staff` (with `meta.roles`) and `guest`.

## 15. Error handling

### Backend

One custom exception class carries every business-rule failure. All rendering happens in one place, `bootstrap/app.php`.

```php
// app/Exceptions/ApiException.php
final class ApiException extends RuntimeException
{
    public function __construct(
        public readonly string $errorCode,          // e.g. 'CAPACITY_REACHED'
        string $message,                           // human text shown to the user
        public readonly int $status = 422,
        public readonly array $extra = [],         // e.g. ['attempts_left' => 4]
    ) { parent::__construct($message); }
}
```

```php
// bootstrap/app.php
->withExceptions(function (Exceptions $exceptions) {
    $exceptions->shouldRenderJsonWhen(fn ($request) => $request->is('api/*'));

    $exceptions->render(fn (ApiException $e) => response()->json(
        ['message' => $e->getMessage(), 'code' => $e->errorCode] + $e->extra, $e->status));

    $exceptions->render(fn (ValidationException $e) => response()->json([
        'message' => $e->getMessage(), 'code' => 'VALIDATION_FAILED', 'errors' => $e->errors()], 422));

    $exceptions->render(fn (AuthenticationException $e) => response()->json(
        ['message' => 'Please sign in again.', 'code' => 'UNAUTHENTICATED'], 401));

    $exceptions->render(fn (AuthorizationException|AccessDeniedHttpException $e) => response()->json(
        ['message' => 'You do not have access to this.', 'code' => 'FORBIDDEN'], 403));

    $exceptions->render(fn (NotFoundHttpException $e) => response()->json(
        ['message' => 'Not found.', 'code' => 'NOT_FOUND'], 404));

    $exceptions->render(fn (ThrottleRequestsException $e) => response()->json(
        ['message' => 'Too many attempts. Please wait a moment.', 'code' => 'TOO_MANY_REQUESTS'], 429, $e->getHeaders()));
})
```

- **Anything else:** with `APP_DEBUG=false`, Laravel returns `{"message":"Server Error"}` with status 500. A final `render` adds `code: SERVER_ERROR`. The full exception goes to the log channel, never to the response.
- **Services** throw `ApiException` (for example `new ApiException('CAPACITY_REACHED', 'The Submarine Walkthrough is full on that day.', 409, ['venue' => 'submarine'])`). Controllers do not catch exceptions.
- **Transactions:** any exception inside `DB::transaction` rolls back. The scan service writes its `scan_events` row inside the same transaction, so a crash never leaves a decision half-recorded.
- **Jobs:** `SendBookingConfirmation` retries 3 times with backoff. After the last try it marks the `deliveries` row `failed` with the error text. The booking itself stays confirmed.
- **Logging:** daily log files in production, and the `sms.log` channel in dev. Scan denials are business data kept in `scan_events`, not log entries.

### Frontend

| Status | Behaviour |
| --- | --- |
| 422 | The caller maps `errors` to fields with `useFormErrors`. A domain `code` without `errors` (for example `OTP_INVALID`) shows `message` inline where the form expects it. |
| 401 | `useApi` clears the session cookie and redirects to the matching sign-in page with `redirect=` |
| 403 | Toast "You do not have access to this." Staff are sent to their `home`. |
| 404 | Detail pages show `error.vue` ("We couldn't find that booking"). Lists never 404. |
| 409 | Toast with `message`. The wizard also reloads the booking config (for example when capacity has changed). |
| 429 | Toast with `message`. OTP forms start the countdown from `resend_in` or `Retry-After`. |
| 5xx or network | Toast "Something went wrong. Try again." with a Retry action when the call was a read |

On the scanner, a network failure shows a neutral grey "Not checked — connection lost" result, so a denial is never assumed. The barcode input keeps focus.

## 16. File and image upload strategy

**No uploads are needed.** The video shows no photographs, avatars or file inputs.

- Avatars are initials.
- Venue visuals are gradients and icons fixed in code.
- Barcodes are drawn in the browser from `tickets.code`.

Static images (favicon, OG image, logo SVG) ship in `frontend/public/`.

If e-mailed tickets need barcode images, `picqer/php-barcode-generator` renders them as inline SVG or PNG at send time. Nothing is stored.

If admins later need to upload venue photos, the plan is: Laravel `Storage` on the `public` disk (S3 in production), `image|mimes:jpg,png,webp|max:4096` validation, a `media` column on `venues`, and uploads only through a super admin endpoint. It stays out of scope until someone asks for it.

## 17. Environment variables

### backend/.env

| Variable | Dev value | Production | Purpose |
| --- | --- | --- | --- |
| APP\_NAME | "Maritime Heritage Museum" | same | Mail sender name |
| APP\_ENV | local | production |  |
| APP\_KEY | generated | generated, secret | Encryption |
| APP\_DEBUG | true | **false** | Never true in production |
| APP\_URL | http://localhost:8000 | https://api.example.com |  |
| APP\_TIMEZONE | Asia/Kolkata | Asia/Kolkata | Museum-local "today" |
| FRONTEND\_URL | http://localhost:3000 | https://example.com | CORS origin, links in e-mails |
| DB\_CONNECTION / DB\_HOST / DB\_PORT | mysql / 127.0.0.1 / 3306 | mysql / private host / 3306 | XAMPP MySQL in dev |
| DB\_DATABASE / DB\_USERNAME / DB\_PASSWORD | museum / root / (empty) | museum / app user / secret | Least-privilege user in production |
| QUEUE\_CONNECTION | database | database |  |
| CACHE\_STORE | database | database (or redis later) |  |
| LOG\_CHANNEL / LOG\_LEVEL | stack / debug | daily / warning |  |
| MAIL\_MAILER | log | smtp | E-mails go to `laravel.log` in dev |
| MAIL\_HOST / MAIL\_PORT / MAIL\_USERNAME / MAIL\_PASSWORD | — | provider values |  |
| MAIL\_FROM\_ADDRESS | tickets@museum.local | tickets@example.com |  |
| SMS\_DRIVER | log | msg91 (to be chosen) | Chooses the `SmsSender` binding |
| SMS\_API\_KEY / SMS\_SENDER\_ID / SMS\_TEMPLATE\_ID | — | provider values | Indian DLT template registration needed |
| PAYMENT\_DRIVER | simulated | simulated (or razorpay later) | Chooses the `PaymentGateway` binding |
| RAZORPAY\_KEY\_ID / RAZORPAY\_KEY\_SECRET | — | later |  |
| OTP\_EXPOSE\_IN\_RESPONSE | true | **false** | The "Development mode" callout |
| OTP\_TTL\_SECONDS / OTP\_MAX\_ATTEMPTS / OTP\_RESEND\_SECONDS | 300 / 5 / 45 | same |  |
| VISITOR\_TOKEN\_DAYS / STAFF\_TOKEN\_HOURS | 30 / 12 | same | Token expiry |
| SEED\_DEMO\_DATA | true | false | Sample visitors and bookings |

`config/museum.php` reads the `OTP_*`, token and `SEED_DEMO_DATA` values. Application code calls `config('museum.otp.ttl')` and never `env()`, so `config:cache` works.

### frontend/.env

| Variable | Dev value | Production | Purpose |
| --- | --- | --- | --- |
| NUXT\_PUBLIC\_API\_BASE | http://localhost:8000/api/v1 | https://api.example.com/api/v1 | Browser calls |
| NUXT\_API\_BASE\_SERVER | (empty) | http://backend.internal/api/v1 | SSR calls over the private network |
| NUXT\_PUBLIC\_SITE\_URL | http://localhost:3000 | https://example.com | Canonical URLs, sitemap, OG tags |
| NUXT\_PUBLIC\_SHOW\_DEMO\_ACCOUNTS | true | **false** | The demo accounts box on /staff-login |

## 18. Development and production configuration

### Development (this machine: Linux + XAMPP)

- **MySQL:** XAMPP's MariaDB/MySQL on 3306. The `museum` database uses `utf8mb4_unicode_ci`. If XAMPP ships MariaDB rather than MySQL 8, the schema still works: it uses no MySQL-only features, and JSON columns are stored as `LONGTEXT` with a check constraint. Phase 0 checks the version.
- **Backend:** `php artisan serve` on :8000, plus `php artisan queue:work` and `php artisan schedule:work` in two more terminals. Or a single `composer run dev`, which starts all three.
- **Frontend:** `npm run dev` on :3000.
- **Seeds:** `php artisan migrate:fresh --seed` gives the exact venues, 24 prices, settings and demo staff from the video. `SEED_DEMO_DATA=true` adds the sample bookings (Arjun Mehta, Kenji Tanaka and others) so the admin screens have data.
- **Tools:** Laravel Pint, Pest, `npm run lint` (ESLint via `@nuxt/eslint`), `vue-tsc --noEmit`.
- **Mail and SMS:** both written to the log, and the OTP is also returned in the response.

### Production

| Part | Setup |
| --- | --- |
| Frontend | `nuxt build` → Node server (`.output/server/index.mjs`) under PM2 or a container, behind Nginx. Static assets get long cache headers. |
| Backend | PHP-FPM 8.3+ behind Nginx; `composer install --no-dev --optimize-autoloader`; `php artisan config:cache route:cache event:cache`; `php artisan migrate --force` during deploy |
| Workers | Supervisor runs `php artisan queue:work --tries=3`. Cron runs `* * * * * php artisan schedule:run`. |
| Database | MySQL 8.4 with daily backups and point-in-time binlogs. The app user has no `DROP` or `GRANT` rights. |
| Domains | `example.com` (Nuxt) and `api.example.com` (Laravel), both HTTPS only with HSTS |
| Scheduler jobs | `tickets:expire` at 00:05 IST; `model:prune` (OTP codes) at 03:00; `sanctum:prune-expired --hours=24` at 03:10 |
| Monitoring | Laravel log to file with rotation; uptime check on `/up` (Laravel's health route) |

**Boot guard:** `AppServiceProvider` throws on boot if `APP_ENV=production` and `OTP_EXPOSE_IN_RESPONSE` or `APP_DEBUG` is true.

## 19. Security considerations

| Risk | Control |
| --- | --- |
| Price tampering | The server prices every basket (`PricingService`). Request bodies contain no amounts. `booking_items` freezes the prices that were charged. |
| OTP brute force | 6 digits, 5 attempts per code, 5-minute expiry, codes stored hashed, throttles per number and per IP, resend cooldown |
| SMS pumping (cost abuse) | Throttle per IP and per number. Indian numbers only while the museum serves India (other dial codes can be enabled in config). Daily SMS cap in config. |
| Staff credential stuffing | Throttle by e-mail and IP. One generic error message. bcrypt. Minimum password length 6 (we recommend 8). |
| Account enumeration | Staff login never says whether an account exists. Visitor bookings of other people return 404, not 403. |
| IDOR (guessing IDs) | Visitor queries always go through `$request->user()->bookings()`. Random 11-character codes (about 2^55). No numeric ids in visitor URLs. |
| Privilege escalation | Role is read from the database on every request. Only superadmins can manage staff. A superadmin cannot demote or delete themselves, so at least one always remains. |
| Race conditions | `lockForUpdate` on venue rows (capacity) and on the ticket (scans), inside transactions. The unique `(ticket_id, venue_room_id)` constraint is a final guard. |
| Mass assignment | `$fillable` on every model. Controllers pass `$request->validated()` only. |
| SQL injection | Eloquent and the query builder with bindings only. Search terms go through `where('col', 'like', "%{$escaped}%")` with `%` and `_` escaped. |
| XSS | Vue escapes output; `v-html` is never used. Strict CSP from Nuxt (`default-src 'self'; connect-src 'self' <api>; img-src 'self' data:; frame-ancestors 'none'`). Tokens are short-lived. |
| CSRF | Not applicable to bearer tokens. CORS allows only the frontend origin. |
| Secrets | `.env` is never committed. `.env.example` has no real values. The production boot guard (section 18). |
| Personal data | Mobile numbers, e-mails and names are shown in full only to admins. Logs never contain OTP codes or tokens. A retention policy for old bookings is still to be decided. |
| Transport | HTTPS only, HSTS, secure cookies |
| Dependencies | `composer audit` and `npm audit` in CI |
| Audit trail | `scan_events` is append-only (no update or delete routes). `tariffs.updated_by` records who changed prices. Staff are soft-deleted. |

## 20. Responsive strategy

We design mobile-first with Tailwind's default breakpoints (`sm` 640, `md` 768, `lg` 1024, `xl` 1280). The video's 1024 px desktop is the `lg` reference. There is one codebase and no separate mobile components.

| Area | Below `md` | `md`–`lg` | `lg` and up (as in the video) |
| --- | --- | --- | --- |
| Public header | Logo + "Book tickets" + hamburger (slide-down menu with links and sign in) | Same as `lg`, tighter spacing | Full nav |
| Home hero | Text first, ticket card below, smaller H1 (clamp 36–52 px) | Two columns | Two columns |
| Card grids (venues, tariffs, info) | 1 column | 2 columns | 3 or 2 columns as shown |
| What to see rows | Stacked; INSIDE card below the text | Stacked | Two columns |
| Sign-in | Promo panel hidden; form full width | Promo above the form | Side by side |
| Booking wizard | Stepper shows numbers only; basket becomes a sticky bottom bar ("Total ₹1,150 · View") that opens a sheet | Basket below the form | Basket in a sticky right column |
| Visitor rows | Fields stacked | 3 fields in a row | 3 fields in a row |
| Wallet / tickets | 1 column; booking card actions wrap under the price | 2 columns for ticket cards | As shown |
| Scanner | Session log collapses into a drawer with a count badge; large touch targets (min 48 px); input stays at the bottom, above the keyboard | Two columns | Two columns |
| Admin | Sidebar becomes an off-canvas drawer (menu button in the top bar); tables scroll sideways inside their card, first column fixed | Sidebar collapses to icons | Full sidebar |
| Modals | Full-screen sheet | Centred | Centred |

- Touch targets are at least 44 px everywhere.
- The layout must work at 360 px wide with no page-level sideways scroll.
- Print styles (`@media print`) show only the ticket cards on the confirmation and ticket pages.
- `prefers-reduced-motion` turns off non-essential animations.

## 21. SEO strategy

Only the four public pages matter for search. Every other route is marked `noindex`.

- **Rendering:** SSR with `swr` caching (section 1), so crawlers get full HTML with prices and opening hours.
- **Meta:** each page sets `useSeoMeta({ title, description, ogTitle, ogDescription, ogImage })`. The title template is `%s · Maritime Heritage Museum`, and the canonical URL comes from `NUXT_PUBLIC_SITE_URL`.
- **Structured data** (JSON-LD in `useHead`):
  - `Museum` with address, geo, `openingHoursSpecification` (built from settings, closed Mondays) and telephone, on the home and plan-your-visit pages.
  - `Offer`/`PriceSpecification` per venue on tickets-prices.
  - `FAQPage` on plan-your-visit.
- **Sitemap and robots:** `@nuxtjs/sitemap` lists the four public URLs. `robots.txt` disallows `/book`, `/my-tickets`, `/bookings`, `/sign-in`, `/staff-login`, `/scanner` and `/admin`. Those pages also set `<meta name="robots" content="noindex">`.
- **Performance:** self-hosted fonts through `@nuxt/fonts` with `font-display: swap`, no hero photographs, SVG icons, and a JS payload kept small on public pages (the admin and scanner code lives in separate route chunks). The target is Lighthouse 90+ on mobile for the four public pages.
- **Semantics:** one `h1` per page, landmark elements (`header`, `nav`, `main`, `footer`), a real `<button>` for the FAQ accordion with `aria-expanded`, and `lang="en-IN"`.
