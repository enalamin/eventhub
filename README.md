# EventHub

A Laravel 13 application with role-based authentication for an events platform. It ships with four account types — **Super Admin**, **Admin**, **Organiser** and **Customer** — a pre-seeded super admin, a public customer sign-up, staff management, an organiser customer list that is strictly scoped to the organiser's organisation, a full event builder (one-off and recurring, with sessions per date) and a public event catalogue with ticketing and Stripe Checkout.

The UI is built with Blade, Tailwind CSS v4 and a small amount of vanilla JavaScript (no SPA framework).

---

## Features

| Area | What it does |
| --- | --- |
| **Authentication** | One sign-in page for every role; each role is redirected to its own dashboard after login. Login throttling (5 attempts / 60 s per email + IP, plus a 20 req/min rate limit). Suspended accounts are rejected and signed out. |
| **Sign-up** | Public registration always creates a **Customer**. The customer either picks an existing organisation or creates a new one in the same step. Roles cannot be forged through the form. |
| **Super Admin** | Sees platform-wide statistics, every organisation and the most recent accounts. Can create, edit, suspend and delete **Admin** and **Organiser** accounts in any organisation. The super admin account cannot be created through the UI and cannot be suspended or deleted from the staff screens. |
| **Admin** | Manages the team (admins and organisers) of **their own organisation only**. Sees organisation-level statistics and recent customers. Cannot create super admins or customers from the staff form. |
| **Organiser** | Read-only overview of the customers belonging to their organisation, with search, status filter, sorting, pagination, a customer detail page and the ability to suspend/reactivate a customer. Every query is anchored on `organisation_id`, so customers of other organisations are invisible (direct URL access returns 404). |
| **Events** | Organisers and admins create events for **their own organisation**. An event is either **one-off** or **recurring** (weekly / biweekly, monthly, or a custom interval of N days). Each date of an event carries its own **time slots (sessions)** with a title, start/end time, price and capacity. Events can be published, unpublished, cancelled or completed, and have an optional booking window and a maximum tickets per order. |
| **Schedule** | A recurring rule is materialised into concrete dates. The session template is copied onto every date. Dates can also be added by hand, and dates or sessions that already carry bookings are never removed by a schedule change. |
| **Catalogue** | Every **published, upcoming** event of **every** organisation is browsable without an account at `/events`, with search, organisation and date filters. The landing page at `/` previews the next six events and links into the catalogue. |
| **Booking & payment** | Customers book the **whole event**, a **single date** or a **single session**. Capacity, session capacity and the maximum per order are enforced. Bookings are held as `pending` and confirmed by a **Stripe Checkout** webhook (without Stripe keys they are confirmed immediately). Every booking has a human-readable reference and a printable ticket. |
| **Customer** | A personal dashboard showing their organisation and account details, plus profile and password management, a list of their bookings and a cancel action on unpaid bookings. |
| **Profile & security** | Every signed-in user can update their name, email, phone and password. |

### Role / permission matrix

| Capability | Super Admin | Admin | Organiser | Customer |
| --- | :-: | :-: | :-: | :-: |
| Sign in / profile / change password | ✅ | ✅ | ✅ | ✅ |
| Public sign-up (creates a Customer) | – | – | – | ✅ |
| View platform-wide dashboard | ✅ | – | – | – |
| View organisation dashboard | – | ✅ | ✅ | – |
| Create / edit Admin accounts | ✅ (any org) | ✅ (own org) | – | – |
| Create / edit Organiser accounts | ✅ (any org) | ✅ (own org) | – | – |
| Suspend / delete staff accounts | ✅ (any org) | ✅ (own org) | – | – |
| View customer list of own organisation | – | – | ✅ | – |
| Suspend / reactivate customers | – | – | ✅ (own org) | – |
| Create / edit events | ✅ (any org) | ✅ (own org) | ✅ (own org) | – |
| Publish / unpublish events | ✅ (any org) | ✅ (own org) | ✅ (own org) | – |
| Browse published events | ✅ | ✅ | ✅ | ✅ |
| Book an event / date / session | – | – | – | ✅ |
| View own bookings | – | – | – | ✅ |
| View own dashboard | – | – | – | ✅ |


---

## Requirements

- PHP **8.3+** with `pdo_pgsql` / `pgsql` **and** `mbstring`, `xml`, `curl`, `zip`, `gd`, `intl`, `bcmath`
- PostgreSQL **12+** running locally (the app is configured for **PostgreSQL by default**)
- [Composer](https://getcomposer.org) 2.x
- Node.js **20+** and npm

## Setup (PostgreSQL)

```bash
# 1. Install PHP dependencies
composer install

# 2. Environment file (already points at pgsql — edit DB_* values to match your Postgres)
cp .env.example .env
php artisan key:generate

# 3. Create the database and role in PostgreSQL (one-off)
#    Run as the postgres superuser, e.g.:  sudo -u postgres psql
#    CREATE ROLE eventhub LOGIN PASSWORD 'secret';
#    CREATE DATABASE eventhub OWNER eventhub;
#    then put DB_USERNAME=eventhub and DB_PASSWORD=secret in .env

# 4. Run migrations + seeders
php artisan migrate --seed

# 5. Install front-end dependencies and build assets
npm install
npm run build

# 6. Start the app
php artisan serve
```

Open <http://127.0.0.1:8000>.

`.env.example` ships with these values, which match the SQL above — change them to whatever your local Postgres uses:

```dotenv
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=eventhub
DB_USERNAME=eventhub
DB_PASSWORD=secret
```

### Alternative: SQLite

SQLite still works if you prefer a zero-setup file database. In `.env` set `DB_CONNECTION=sqlite` (and remove the `DB_*` host lines), then `touch database/database.sqlite && php artisan migrate --seed`.

### Troubleshooting PostgreSQL

| Symptom | Fix |
| --- | --- |
| `could not find driver` | Enable the extension: `php -m \| grep pgsql` should show `pdo_pgsql`. On Ubuntu/Debian: `sudo apt install php8.3-pgsql` then restart the web server / CLI. On macOS Homebrew: the `php` formula includes it; on Windows enable `extension=pdo_pgsql` in `php.ini`. |
| `connection refused` (port 5432) | Postgres isn't running: `sudo service postgresql start` (Linux) or `brew services start postgresql@16` (macOS). |
| `password authentication failed for user "eventhub"` | The role/password in `.env` doesn't match. Create it once: `CREATE ROLE eventhub LOGIN PASSWORD 'secret';` or update `DB_PASSWORD`. |
| `database "eventhub" does not exist` | `CREATE DATABASE eventhub OWNER eventhub;` (as the `postgres` user), or change `DB_DATABASE` to an existing DB. |
| `permission denied for schema public` | Grant ownership: `ALTER DATABASE eventhub OWNER TO eventhub;` — or run `GRANT ALL ON SCHEMA public TO eventhub;` as the DB owner. |
| `SQLSTATE[08006] ... timeout` | Wrong `DB_HOST`/`DB_PORT`. For a local server use `127.0.0.1` and `5432`; for Docker use the mapped port (e.g. `5433:5432` → `DB_PORT=5433`). |
| `relation "users" does not exist` | Migrations weren't run against this database: `php artisan migrate --seed`. |

> **Note on `npm install`:** if your npm registry mirror rejects the package tarballs (`EALLOWREMOTE`), run `npm install --registry=https://registry.npmjs.org` once. During development use `npm run dev` for hot reload, or `npm run build` for production assets.

> **Demo data:** with the default `.env.example`, `php artisan migrate --seed` creates only the super admin. To also seed the demo organisations, staff and customers listed below, set `DEMO_DATA=true` in `.env` and run `php artisan db:seed` (or re-run `php artisan migrate:fresh --seed`).

### Environment variables

| Variable | Default | Purpose |
| --- | --- | --- |
| `APP_NAME` | `EventHub` | Name shown in the UI |
| `DB_CONNECTION` | `pgsql` | PostgreSQL by default (`.env.example`). Set to `sqlite` to use a file database instead |
| `DB_HOST` / `DB_PORT` | `127.0.0.1` / `5432` | PostgreSQL server |
| `DB_DATABASE` | `eventhub` | PostgreSQL database name |
| `DB_USERNAME` / `DB_PASSWORD` | `eventhub` / *(empty)* | PostgreSQL role credentials |
| `DEMO_DATA` | `false` | When `true`, `php artisan db:seed` also seeds demo organisations, staff, customers and sample events |
| `SUPER_ADMIN_NAME` | `Alex Morgan` | Name of the pre-seeded super admin |
| `SUPER_ADMIN_EMAIL` | `superadmin@eventhub.test` | Email of the pre-seeded super admin |
| `SUPER_ADMIN_PASSWORD` | `SuperAdmin@123` | Password of the pre-seeded super admin (only used when the account is first created; change it afterwards) |
| `STRIPE_SECRET_KEY` | *(empty)* | Stripe secret key. When empty, bookings are confirmed immediately without a payment provider |
| `STRIPE_PUBLIC_KEY` | *(empty)* | Stripe publishable key |
| `STRIPE_WEBHOOK_SECRET` | *(empty)* | Signing secret of the Stripe webhook endpoint. Required for `POST /webhooks/stripe` to accept payloads |

The super admin is **always** seeded by `php artisan db:seed` and `php artisan migrate --seed`, regardless of `DEMO_DATA`. Re-running the seeder is idempotent and will not overwrite an existing super admin's password.

### Stripe

Bookings are held as `pending` while the customer pays, and are confirmed when Stripe calls the webhook:

```bash
# Point Stripe at your local app
stripe listen --forward-to localhost:8000/webhooks/stripe
```

The signing secret printed by `stripe listen` is what `STRIPE_WEBHOOK_SECRET` must contain. `POST /webhooks/stripe` is public (Stripe cannot sign in) but every payload's signature is verified against that secret before a booking is touched; an invalid or unsigned payload is rejected with `400`.

Because Stripe cannot hold a session, the webhook path is exempt from CSRF verification (`webhooks/*` in `bootstrap/app.php`). Every other web route still requires a CSRF token.

If `STRIPE_SECRET_KEY` is left empty the application falls back to a `NullGateway`, which confirms bookings straight away. That keeps the whole booking flow usable (and testable) without a Stripe account.

#### How the payment flow protects the customer and the organiser

| Situation | What happens |
| --- | --- |
| The event is free (`price_cents = 0`) | Stripe is skipped entirely and the booking is confirmed immediately — a zero-amount Checkout session would be rejected by Stripe |
| Stripe cannot be reached | The gateway throws `PaymentFailedException`; the customer sees an error and the booking stays `pending`. A provider failure never grants a free ticket |
| The customer books twice | An identical `pending` booking is reused instead of creating a second one, the checkout request carries an idempotency key derived from the booking reference, and the route is throttled to 20 attempts per minute per customer |
| The event price changes after booking | The amount charged comes from `booking->amount_cents`, not from the current event price, so the customer always pays what was agreed |
| The customer returns from the checkout | The booking is confirmed straight away by asking Stripe directly, so the ticket is not waiting on the webhook |
| The customer cancels | The Stripe Checkout session is expired, so the customer cannot pay for a booking that no longer exists |
| The webhook arrives | The signature is verified, then the session must be `paid`, belong to the booking, and have charged exactly `booking->amount_cents` before the booking is confirmed |
| A delayed payment method settles late | `checkout.session.async_payment_succeeded` confirms the booking and `checkout.session.async_payment_failed` cancels it |
| The booking is still unpaid | The ticket page shows a **Pay now** button that sends the customer back to the checkout |

---

## Seeded accounts

### Super Admin (always seeded)

| Email | Password |
| --- | --- |
| `superadmin@eventhub.test` | `SuperAdmin@123` |

### Demo accounts (seeded when `DEMO_DATA=true`)

All demo accounts use the password `password`.

| Role | Organisation | Email |
| --- | --- | --- |
| Admin | Brightwave Events | `admin@eventhub.test` |
| Admin | Northstar Conferences | `admin@northstar.events` |
| Organiser | Brightwave Events | `organiser@eventhub.test` |
| Organiser | Northstar Conferences | `organiser@northstar.events` |
| Organiser | Summit Live | `organiser@summitlive.io` |
| Organiser | Harbour & Pine Weddings | `organiser@harbourpine.co` |
| Customer | Brightwave Events | `customer@eventhub.test` |
| Customer | Northstar Conferences | `liam.chen@northstar.events` |
| Customer | Summit Live | `customer@summitlive.io` |
| Customer | Harbour & Pine Weddings | `customer@harbourpine.co` |

Suspended demo accounts: `wyatt.barnes@example.com`, `oliver.smith@example.com`, `willow.brooks@example.com`.

Try signing in as `organiser@eventhub.test` and confirm that only Brightwave Events customers are listed, then sign in as `organiser@northstar.events` to see a different list.

### Demo events

`DemoEventSeeder` (run automatically with `DEMO_DATA=true`) adds a handful of published events across the demo organisations, covering every recurrence type:

| Event | Organisation | Shape |
| --- | --- | --- |
| Autumn Product Summit | Brightwave Events | One day, five sessions |
| Tuesday Design Clinic | Brightwave Events | Weekly, every other Tuesday, six dates |
| Monthly Leadership Forum | Northstar Conferences | Monthly, four dates |
| Pop Up Screening Series | Summit Live | Custom interval of 14 days, four dates |
| Wedding Planning Masterclass | Harbour & Pine Weddings | Two day event, four sessions |
| Winter Strategy Summit (draft) | Northstar Conferences | Draft — invisible to customers |

Run it on its own with `php artisan db:seed --class=DemoEventSeeder`. It is idempotent: an event whose slug already exists for the organisation is skipped.

---

## Routes

| Method | URI | Name | Access |
| --- | --- | --- | --- |
| GET | `/` | `home` | Public landing page with the next upcoming events |
| GET | `/login` | `login` | Guest |
| POST | `/login` | `login.store` | Guest, throttled |
| GET | `/signup` | `register` | Guest |
| POST | `/signup` | `register.store` | Guest, throttled — creates a Customer |
| POST | `/logout` | `logout` | Authenticated |
| GET | `/profile` | `profile.edit` | Authenticated |
| PATCH | `/profile` | `profile.update` | Authenticated |
| PUT | `/profile/password` | `profile.password` | Authenticated |
| GET | `/admin/dashboard` | `admin.dashboard` | Super Admin, Admin |
| GET | `/admin/staff` | `admin.staff.index` | Super Admin, Admin |
| GET | `/admin/staff/create` | `admin.staff.create` | Super Admin, Admin |
| POST | `/admin/staff` | `admin.staff.store` | Super Admin, Admin |
| GET | `/admin/staff/{staff}` | `admin.staff.show` | Super Admin, Admin (own org) |
| GET | `/admin/staff/{staff}/edit` | `admin.staff.edit` | Super Admin, Admin (own org) |
| PATCH | `/admin/staff/{staff}` | `admin.staff.update` | Super Admin, Admin (own org) |
| PATCH | `/admin/staff/{staff}/status` | `admin.staff.status` | Super Admin, Admin (own org) |
| DELETE | `/admin/staff/{staff}` | `admin.staff.destroy` | Super Admin, Admin (own org) |
| GET | `/organiser/dashboard` | `organiser.dashboard` | Organiser |
| GET | `/organiser/customers` | `organiser.customers.index` | Organiser — own organisation only |
| GET | `/organiser/customers/{customer}` | `organiser.customers.show` | Organiser — own organisation only |
| PATCH | `/organiser/customers/{customer}/status` | `organiser.customers.status` | Organiser — own organisation only |
| GET | `/events` | `events.index` | Public — published, upcoming events |
| GET | `/events/{event}` | `events.show` | Public — published events only |
| POST | `/events/{event}/book` | `customer.events.book` | Customer |
| GET | `/admin/events` | `admin.events.index` | Super Admin, Admin |
| GET | `/admin/events/create` | `admin.events.create` | Super Admin, Admin |
| POST | `/admin/events` | `admin.events.store` | Super Admin, Admin |
| GET | `/admin/events/{event}` | `admin.events.show` | Super Admin, Admin (own org) |
| GET | `/admin/events/{event}/edit` | `admin.events.edit` | Super Admin, Admin (own org) |
| PATCH | `/admin/events/{event}` | `admin.events.update` | Super Admin, Admin (own org) |
| PATCH | `/admin/events/{event}/status` | `admin.events.status` | Super Admin, Admin (own org) |
| DELETE | `/admin/events/{event}` | `admin.events.destroy` | Super Admin, Admin (own org) |
| POST | `/admin/events/{event}/dates` | `admin.events.occurrences.store` | Super Admin, Admin (own org) |
| DELETE | `/admin/events/{event}/dates/{occurrence}` | `admin.events.occurrences.destroy` | Super Admin, Admin (own org) |
| GET | `/organiser/events` | `organiser.events.index` | Organiser — own organisation only |
| GET | `/organiser/events/create` | `organiser.events.create` | Organiser |
| POST | `/organiser/events` | `organiser.events.store` | Organiser |
| GET | `/organiser/events/{event}` | `organiser.events.show` | Organiser — own organisation only |
| GET | `/organiser/events/{event}/edit` | `organiser.events.edit` | Organiser — own organisation only |
| PATCH | `/organiser/events/{event}` | `organiser.events.update` | Organiser — own organisation only |
| PATCH | `/organiser/events/{event}/status` | `organiser.events.status` | Organiser — own organisation only |
| DELETE | `/organiser/events/{event}` | `organiser.events.destroy` | Organiser — own organisation only |
| POST | `/organiser/events/{event}/dates` | `organiser.events.occurrences.store` | Organiser |
| DELETE | `/organiser/events/{event}/dates/{occurrence}` | `organiser.events.occurrences.destroy` | Organiser |
| GET | `/account/dashboard` | `customer.dashboard` | Customer |
| GET | `/account/bookings` | `customer.bookings.index` | Customer |
| GET | `/account/bookings/{booking}` | `customer.bookings.show` | Customer — own bookings only |
| POST | `/account/bookings/{booking}/pay` | `customer.bookings.pay` | Customer — own bookings only |
| DELETE | `/account/bookings/{booking}` | `customer.bookings.destroy` | Customer — own bookings only |
| POST | `/webhooks/stripe` | `webhooks.stripe` | Public — Stripe, signature verified |

Access control is enforced in three layers:

1. **`auth:web`** — guests are redirected to `/login`.
2. **`role:<roles>` middleware** (`App\Http\Middleware\RoleGuard`) — checks the user's `role` enum; a user hitting another role's area is redirected to their own dashboard with a message, and suspended users are logged out.
3. **Query scoping** — `User::scopeManageableBy($actor)` limits admins to their organisation's staff, `Organiser\CustomerController::customersFor()` anchors every customer query (list, detail, status toggle, search, stats) on the organiser's `organisation_id`, and `ManagesEvents::eventsQuery()` anchors every event query on the event's organisation. Foreign records return `404` or `403`.

---

## How events and bookings fit together

```
Event                 one rule + one agenda template
 └─ EventOccurrence   one concrete date  (source: rule | manual)
     └─ EventSession  one time slot on that date
Booking               a customer ticket for an event, a date or a session
```

- The **rule** on the event (`recurrence_type`, `recurrence_interval`, `recurrence_days`, `recurrence_end_date`, `recurrence_count`) is turned into concrete dates by `EventScheduleService::sync()`. The agenda (`session_template`) is copied onto every generated date.
- A booking stores an optional `event_occurrence_id` and an optional `event_session_id`: both null = the whole event, occurrence only = a single date, both set = a single session.
- Capacity is checked per session, then per date, then against the event's own capacity. `max_per_order` caps the quantity of a single order.
- Dates and sessions that already hold a `pending` or `confirmed` booking are protected: changing the recurrence rule never deletes a date a customer has paid for.

---

## Project structure

```
app/
  Enums/UserRole.php                  Role enum + labels + home routes
  Enums/EventStatus.php               draft / published / cancelled / completed
  Enums/RecurrenceType.php            none / weekly / monthly / custom
  Enums/BookingStatus.php             pending / confirmed / cancelled / refunded
  Enums/BookingTarget.php             event / occurrence / session
  Http/Controllers/
    Auth/LoginController.php          Sign in / out with per-account throttling
    Auth/RegisterController.php       Public customer sign-up (existing or new org)
    Admin/DashboardController.php     Super admin & admin dashboards
    Admin/StaffController.php         Staff CRUD, scoped by actor
    Admin/EventController.php         Admin event portal (uses ManagesEvents)
    Organiser/DashboardController.php
    Organiser/CustomerController.php  Scoped customer list / detail / status
    Organiser/EventController.php     Organiser event portal (uses ManagesEvents)
    Customer/DashboardController.php
    Customer/EventController.php      Public catalogue + event page
    Customer/BookingController.php    Book / list / cancel bookings
    HomeController.php                 Landing page with the next upcoming events
    Webhook/StripeWebhookController.php  Confirms or cancels bookings
    ProfileController.php
  Http/Controllers/Concerns/ManagesEvents.php  Shared organiser + admin event CRUD
  Http/Middleware/RoleGuard.php       Role-based route guard
  Http/Requests/EventRequest.php      Event validation + attribute mapping
  Http/Requests/StoreStaffRequest.php, UpdateStaffRequest.php
  Models/User.php, Organisation.php   Scopes, accessors, boot guards
  Models/Event.php                    Event, agenda template, helper accessors
  Models/EventOccurrence.php          One date of an event
  Models/EventSession.php             One time slot on a date
  Models/Booking.php                  A ticket, its target and its status
  Services/SessionManager.php         Terminates sessions for suspended users
  Services/EventScheduleService.php   Rule → concrete dates + sessions
  Services/BookingService.php         Capacity rules, booking lifecycle
  Services/Payments/PaymentGateway.php  Payment abstraction
  Services/Payments/PaymentFailedException.php  Thrown when the provider cannot be reached
  Services/Payments/StripeGateway.php    Stripe Checkout + webhook signature
  Services/Payments/NullGateway.php      Confirms bookings without a gateway
bootstrap/app.php                     Middleware alias, guest/user redirects
config/bootstrap.php                  SUPER_ADMIN_* configuration
database/
  migrations/                         organisations, users (+ role/status/org columns),
                                       events, event_occurrences, event_sessions, bookings
  seeders/SuperAdminSeeder.php        Always-seeded super admin
  seeders/DemoDataSeeder.php          Optional demo data
  seeders/DemoEventSeeder.php         Optional demo events
  factories/                          UserFactory, OrganisationFactory, EventFactory,
                                       EventOccurrenceFactory, EventSessionFactory, BookingFactory
resources/
  css/app.css                         Tailwind v4 theme + component classes
  js/app.js                           Sidebar, dropdowns, password reveal, toasts, pickers
  views/
    welcome.blade.php                 Landing page with the next upcoming events
    auth/                             login, register
    admin/dashboard.blade.php
    admin/staff/                      index, create, edit, show, _form
    organiser/dashboard.blade.php
    organiser/customers/              index, show
    customer/dashboard.blade.php
    customer/events/                  index (catalogue), show (event page)
    customer/bookings/                index, show (ticket)
    events/                           index, create, edit, show, _form (shared by both portals),
                                       _card (catalogue card, shared by the landing page)
    profile/edit.blade.php
    components/                       icon, avatar, badge, alert, stat-card, empty-state, ...
    layouts/                          app, auth, guest, public
    errors/                           403, 404, 419, 429, 500, 503
routes/web.php
tests/Feature/                        Authentication, Registration, RoleAccess,
                                      OrganiserCustomerScope, StaffManagement, SuperAdminSeeder,
                                      EventManagement, CustomerBooking, StripeCheckout, StripeWebhook
```

---

## Testing

```bash
php artisan test
```

> The suite runs against an in-memory SQLite database (`phpunit.xml` overrides `DB_CONNECTION=sqlite` for tests only), so it never touches your PostgreSQL data. The same suite has also been run against PostgreSQL 19 with all tests passing — to force that, run `DB_CONNECTION=pgsql php artisan test` (it uses `DB_DATABASE` from `.env`, so point it at a disposable test database first).

The feature suite covers:

- `AuthenticationTest` — login success/failure, throttling, suspended accounts, logout, guest redirects.
- `RegistrationTest` — customer sign-up with an existing/new organisation, role-forging attempts, duplicate email.
- `RoleAccessTest` — each role can reach its own area and is redirected away from others.
- `OrganiserCustomerScopeTest` — organisers only see/search their organisation's customers, 404 on foreign records, status toggles are scoped.
- `StaffManagementTest` — super admin and admin staff creation rules, organisation scoping, self-protection, deletion/suspension, session termination.
- `SuperAdminSeederTest` — the super admin is seeded idempotently and cannot be created through staff forms.
- `EventManagementTest` — organisation scoping of the event list, one-off / weekly / biweekly / monthly / custom recurrence materialisation, recurrence validation, session validation, publish toggling, manual dates, and protection of dates that already carry bookings.
- `CustomerBookingTest` — catalogue visibility, booking a whole event / a single date / a single session, capacity and `max_per_order` enforcement, booking ownership, cancellation, and the role guards around the booking action.
- `PublicCatalogueTest` — the landing page previews published, upcoming events (and hides drafts and past events), the six-event preview limit, the catalogue's date/session counts, and the ordering by next date.
- `StripeCheckoutTest` — the checkout session sent to Stripe (quantity, unit amount, currency, metadata, idempotency key), free bookings skipping Stripe, provider failures surfacing an error instead of a free ticket, duplicate bookings being reused, paying again from the ticket page, and the immediate-confirmation fallback when Stripe is not configured.
- `StripeWebhookTest` — signature verification (missing, wrong, valid), confirming a completed checkout, rejecting unpaid sessions / wrong amounts / sessions belonging to another booking, delayed payment methods, cancelling an expired checkout, looking the booking up by id or reference, and the CSRF exemption that lets Stripe reach the endpoint without a session.

Current result: **123 tests, 385 assertions, all passing.**

## Code style

```bash
./vendor/bin/pint
```

## Tech stack

- Laravel 13 · PHP 8.3 · PostgreSQL by default (SQLite optional)
- Tailwind CSS v4 (via `@tailwindcss/vite`), Vite 8, Instrument Sans from Bunny Fonts
- Blade components, no JS framework (progressive enhancement only)
- Stripe Checkout for payments (optional, with a no-gateway fallback)
- PHPUnit 12 feature tests
