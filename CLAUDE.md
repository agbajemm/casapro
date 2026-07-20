# CasaPro OS: Engineering Constitution

CasaPro OS is a multi-tenant estate operating system for the Nigerian premium residential market. Laravel 11 + MySQL 8 (single database) + Inertia React (TypeScript) + Flutter mobile. Full spec: docs/PLAYBOOK.md. Decisions log: docs/DECISIONS.md. Current build state: docs/STATE.md. Read all three before any task.

## Non-negotiables
- Single-DB tenancy: every tenant model uses App\Support\Tenancy\BelongsToEstate; every tenant table has estate_id with composite unique indexes; withoutEstateScope() is legal only inside app/Modules/HQ. See PLAYBOOK Section 4.
- Ownership matrix (PLAYBOOK Section 9): write only inside your assigned paths. composer.json, package.json, config/, shared routes, and docs/ are orchestrator-owned. Needed deps go in docs/DEPS.md.
- API-first: any capability the mobile app needs exists in /api/v1 per the frozen contract in docs/api/. Contract changes only via docs/api/CHANGELOG.md with orchestrator approval.
- Money is integer kobo. Timezone Africa/Lagos for display, UTC in storage. Phone numbers E.164.
- Every sensitive action (money, access, occupancy, credential reveal, impersonation) writes audit_logs.
- All external services (Paystack, push, SMS/WhatsApp, vending, SmileID, Anthropic) sit behind driver interfaces with working fakes; the app fully runs with zero external keys.
- AI: only app/Modules/AI talks to the Anthropic API. Features degrade to a designed disabled state without ANTHROPIC_API_KEY. Models come from config('ai.models'), never inline strings.
- AI economy: all requests assemble through PromptAssembler (static-first, cache breakpoints per PLAYBOOK 7B); non-interactive AI work goes through BatchDispatcher; AI-bound images pass ImagePipeline; tool results are lean DTOs; deterministic tasks check ai_cache first.
- Security: docs/SECURITY.md is binding. Every endpoint declares its Policy and throttle class; step-up auth on the SECURITY.md sensitive-action list; encrypted casts on the listed fields; uploads re-encoded via the upload pipeline; dangerouslySetInnerHTML only via the SanitizedHtml component; every feature ships at least one abuse-case test.
- UI: only design-system primitives and tokens; no raw hex, no ad-hoc shadows. Dark default, light supported, reduced-motion respected.
- Style: Pint defaults for PHP, ESLint+Prettier for TS, flutter analyze clean. Conventional commits. Never use em dashes anywhere: code comments, UI copy, docs, commits. Use commas, colons, or parentheses.

## Commands
- Backend: composer dev (serve+queue+vite), php artisan test, php artisan migrate:fresh --seed
- Web: npm run dev / npm run build ; E2E: npm run e2e (from /e2e)
- Flutter (from /mobile): flutter run, flutter analyze, flutter test, flutter test integration_test
- Seeded logins after db:seed are listed in docs/SEED_LOGINS.md

## Definition of done (every task)
Tests written and green for the change, seeded demo data updated if the feature needs it, empty/loading/error states designed, docs/api updated if endpoints changed, docs/STATE.md appended with one line.
