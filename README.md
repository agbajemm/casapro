# CasaPro OS

The automation-first, AI-operated estate operating system for Nigeria's premium residential market: gated communities, serviced estates, and luxury high-rise towers, with a diaspora owner product on top. The system does the work (billing, provisioning, revocation, reconciliation, reminders, reports) and humans approve the sensitive moments.

Laravel 11/12 + MySQL 8 (single database, estate-scoped) + Inertia React (TypeScript) + Flutter mobile. Full spec in docs/PLAYBOOK.md. Architecture decisions in docs/DECISIONS.md. Build state in docs/STATE.md. Security standard in docs/SECURITY.md. API contract in docs/api/.

## What is built

Backend modules M0 to M15 (identity and occupancy, access and gate station, verifiable badge, billing and collections, utilities and metering, operations, community, amenities, wifi, shortlet, deposits, diaspora suite, tours, AI intelligence, community messaging, deliveries) with an Inertia web console (HQ, estate console, gate station, resident web, marketing site) and a Flutter app for residents and shortlet stayers. Everything runs with zero external keys: payments, push, SMS/WhatsApp, vending, identity, and Anthropic all sit behind driver interfaces with working fakes.

## Run it in 10 commands

Prerequisites: PHP 8.2+ with the sodium, pdo_mysql, gd, mbstring, and zip extensions; Composer; MySQL 8 or MariaDB 10.4+ running with a database named `casapro`; Node 20+. (This build was developed on XAMPP: PHP 8.2, MariaDB 10.4. Enable the sodium extension in php.ini, it ships disabled.)

```
git clone <your-remote> casapro && cd casapro
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
npm run build
composer dev            # serve + queue + vite together
```

Then open http://127.0.0.1:8000 for the marketing site and http://127.0.0.1:8000/login for the console. Seeded logins are in docs/SEED_LOGINS.md (every account password is `CasaPro!2026`). The design-system oracle is at http://127.0.0.1:8000/styleguide.

For the mobile app: `cd mobile && flutter pub get && flutter run` (points at http://10.0.2.2:8000 on the Android emulator, http://127.0.0.1:8000 elsewhere).

## Test suites

```
php artisan test                 # backend Pest (484 tests)
cd e2e && npm install && npx playwright test    # web E2E, a11y, security headers (26 tests)
cd mobile && flutter test        # widget + unit (169 tests); flutter analyze must be clean
vendor/bin/phpstan analyse       # static analysis (larastan, level 5)
vendor/bin/pint                  # PHP style
```

The e2e and live-tagged mobile suites need the app served (`php artisan serve`) with the database seeded; the dev server is single-threaded, so Playwright runs at one worker.

## Feature flags: fakes by default, keys light it up

The platform is fully functional with no external credentials. Set these in `.env` to switch a driver from its fake to the real integration; the code does not change.

- `ANTHROPIC_API_KEY` plus `AI_MODEL_FAST` / `AI_MODEL_CORE` / `AI_MODEL_DEEP`: CasaPro Intelligence (concierge, dunning drafts, ticket triage, broadcast composer, budget copilot, inspection comparator, anomaly sentinel, manager copilot, owner reports, and the seven vision automations). Without the key every AI surface renders a designed "Connect CasaPro Intelligence" state (HTTP 200, never an error) and the manual paths carry full function.
- `PAYMENT_DRIVER=paystack` plus `PAYSTACK_SECRET_KEY` / `PAYSTACK_PUBLIC_KEY` / `PAYSTACK_WEBHOOK_SECRET`: real Paystack (virtual accounts, checkout, transfers, webhooks). Default `fake`.
- `PUSH_DRIVER=fcm` plus `FIREBASE_CREDENTIALS` (path to the service-account JSON): real FCM push. Default `fake`. See the Firebase prerequisites below and the FCM smoke checklist in docs/RUNBOOK.md.
- `VENDING_DRIVER`, `MESSAGE_CHANNEL_DRIVER` (SMS/WhatsApp), `IDENTITY_DRIVER` (SmileID), `LOCKER_DRIVER` (smart parcel lockers): all default to fakes with the same light-up pattern.
- `REALTIME_ENABLED=true` plus the `REVERB_*` keys: websocket delivery via Laravel Reverb; otherwise clients poll (30s badges, 8s open chat channel).
- `MEDIA_CDN_HOST` and `REVERB_HOST`: added to the Content-Security-Policy allowlist when set.

## Firebase prerequisites (push, optional)

Push stays a no-op without these; the app runs fully on polling and the in-app center.

1. Create a Firebase project. Add an Android app with package `com.casaproos` and download `google-services.json` into `mobile/android/app/`. Add an iOS app with the same bundle id and download `GoogleService-Info.plist` into `mobile/ios/Runner/`.
2. Generate a Firebase service-account JSON, place it at `storage/app/firebase/service-account.json` (gitignored), and set `FIREBASE_CREDENTIALS` to that path plus `PUSH_DRIVER=fcm`.
3. iOS delivery needs an Apple Developer account: create an APNs auth key, upload it to Firebase Cloud Messaging, and enable the Push Notifications capability in Xcode.

## Turning on CasaPro Intelligence

Paste your Anthropic key into `.env` as `ANTHROPIC_API_KEY`, keep the pinned model ids (Haiku fast, Sonnet core, Opus deep), and use the app: the concierge answers, dunning drafts generate, triage classifies, and the vision automations extract, with the HQ metering page showing token spend, cache hit rate, and batch share. No code changes.

## Repo layout

```
app/Modules/*     backend domain modules (Models, Services, Http, Policies, routes.php, api.php)
app/Support       tenancy (BelongsToEstate, TenantContext, ResolveEstate), driver interfaces + fakes
resources/js      Inertia React app; resources/js/design is the design system
mobile            Flutter app (residents and stayers)
e2e               Playwright suite
docs              PLAYBOOK, DECISIONS, STATE, SECURITY, api/, research/, qa/, RUNBOOK
```

## Production

See docs/RUNBOOK.md: queue workers, the scheduler cron, webhook URLs, the append-only audit-table grant script (MySQL and MariaDB variants), APP_KEY rotation, backup verification, and the NDPR launch checklist.
