# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project

**APCN SPONSOR** — the "J4U Sponsorship Deal Management System", an internal single-source-of-truth web app for managing sponsor deals at APCN 2027. **Login is admin-only** (`j4u`, full CRUD). **Doctors are non-login `role=doctor` User records** (an initiator name + contact + `public_token`, managed under `/doctors`); they never authenticate — they view their own deals read-only through a **public per-doctor link** `/d/{public_token}`, gated by a single global access code (`settings` table, `public_access_code`, editable on the Doctors page).

Authoritative product docs live in `.context/` — read these before feature work:
- `.context/srs.md` — SRS v2.0: functional requirements (FR-xx), schema, business rules (BR-xx), acceptance criteria
- `.context/development-map.md` — workstream/task breakdown and status
- `AGENTS.md` — working principles and the mandated architecture pattern

When source and docs conflict, **source code wins** — then report the inconsistency.

## Stack

PHP 8.3 · Laravel 13 · Livewire 4 + **Mary UI (`robsontenorio/mary`) on daisyUI v5** + Tailwind v4 · Heroicons (via blade-heroicons) · Fortify (auth, passkeys, 2FA) · MySQL 8 in real use, SQLite in-memory for the default test suite. No Docker — the app is served locally via Laragon or `php artisan serve`.

> The UI was migrated off Flux 2 to daisyUI + Mary UI to implement the **APCN 2027 Design System**. `resources/css/app.css` is the single source of truth for the visual language (daisyUI `light`/`dark` themes + `@theme` brand tokens). Rule zero: **no hardcoded hex in Blade/JS** — everything flows through a token. Components are Mary's `<x-...>` (`x-button`, `x-input`, `x-select`, `x-card`, `x-modal`, `x-icon` with `o-`/`s-` Heroicon prefixes) plus plain daisyUI markup (`<table class="table">`, `badge badge-soft badge-*`). Chrome (sidebar/topbar, classes `.apcn-sidebar`/`.apcn-topbar`) is deep navy in **both** themes; light-cream is the default theme with a navy dark mode via Mary's `<x-theme-toggle>` (persists `mary-theme`/`mary-class` in localStorage; no-flash script in `partials/head.blade.php`). Toasts use Mary's `Toast` trait (`$this->success(...)`), rendered by `<x-toast />` in `layouts/app.blade.php`.

## Commands

```bash
composer setup                 # first-time: install, .env, key, migrate, npm build
composer dev                   # run server + queue + vite concurrently (main dev command)

composer test                  # full gate: config:clear + pint --test + phpstan + artisan test
composer lint                  # pint --parallel (format/fix)
composer lint:check            # pint --parallel --test (no changes)
composer types:check           # phpstan analyse (Larastan, level 7)

php artisan test                                   # feature/unit suite on in-memory SQLite (fast)
php artisan test --filter=DealWorkflowTest         # single test class
php artisan test --filter='it finalizes a deal'    # single test by name
php artisan test --configuration=phpunit.mysql.xml # verify against MySQL (needs apcn_sponsor_test DB)

php artisan migrate:fresh --seed   # catalog + admin login (admin@gmail.com / password) + demo doctors + access code (APCN2027)
```

CI on push to `main` (`.github/workflows/deploy.yml`) builds assets and rsyncs to the VPS, then runs `migrate --force` + `config/route/view/event:cache`. Any change to routes, config, or events must survive being cached in production.

## Architecture

Domain logic follows a strict layered pattern (see `AGENTS.md`). Do not put business logic in Blade or Livewire components.

- **Enums** (`app/Enums/`) — backed enums for roles/statuses: `UserRole`, `DealStatus`, `PaymentStatus`, `MaterialStatus`.
- **Models** (`app/Models/`) — Eloquent + relations. `deal_items` is a pivot with its own model `DealItem` (casts `is_addon` bool, `custom_price` decimal). Observers attached via `#[ObservedBy]`.
- **DTOs** (`app/DTOs/<Area>/`) — plain carriers built with `fromRequest()`/static factories; no Model dependencies. Properties are **camelCase** (e.g. `doctorId`, `finalPrice`).
- **Actions** (`app/Actions/<Area>/`) — single-purpose `VerbNounAction` classes with one `execute()`, each wrapped in `DB::transaction`. This is where multi-table writes belong.
- **Services** (`app/Services/`) — orchestrate multiple Actions / read aggregates (e.g. `DashboardService`).
- **Livewire** (`app/Livewire/`) — reactive full-page components; call Actions, hold UI state only.

### Key domain flows

- **RBAC** — the whole authenticated app is admin-only. Every authenticated route group (`routes/web.php`, `routes/settings.php`) carries `role:j4u` (`EnsureUserRole`), which is also a Livewire persistent middleware so it re-runs on `/livewire/update`. `Fortify::authenticateUsing` rejects any login where `role !== j4u`. There is **no registration and no email verification** (both removed from Fortify features — don't re-enable). Livewire mounts also `abort_unless(...->isJ4u())`. In `routes/web.php`, `/deals/create` is registered **before** `/deals/{deal}` so the literal isn't captured by the wildcard.
- **Public pages** — `/d/{token}` (`Public\DoctorPortal`), `/report/{token}` and `/report/{token}/sponsor/{sponsor}` (`layouts.public`). The access-code gate lives in `App\Support\PublicAccess` (server session + rate limit; changing the code revokes unlocks). Never trust a client-writable property for access: `$unlocked`/`$token` are `#[Locked]` and are recomputed from `PublicAccess::isUnlocked()`.
- **Company details** — admin-only (the company never edits anything): legal name, address, NPWP, billing address, many `sponsor_emails` and `sponsor_contacts` (`Sponsors\SponsorCompanyForm` page `sponsors.company`, `UpdateCompanyDetailsAction`, replaces the lists, logs old→new) and `sponsor_documents` (Letter of Agreement / other, `SponsorDocument::uploadRules()`, private disk, `StoreSponsorDocumentAction`; delete needs a reason). Shown on the sponsor page and on every deal page (`<x-company-details>`) for tracing.
- **Files** — deal assets and transfer proofs are stored on the **private** `local` disk (`DealAsset::DISK`, `PaymentTerm::PROOF_DISK`) and served only via authorized `download*` Livewire actions — never `Storage::url()`. Asset uploads use `DealAsset::uploadRules()` (extension whitelist). Deploy never syncs `storage/`.
- **Deal number** — `APCN-YYYY-MM-NNN` (e.g. `APCN-2026-12-001`), NNN restarting every month, month in `app.business_timezone` (WIB). `App\Support\DealNumber::next()` reserves it from `deal_number_sequences` under a row lock inside the create transaction; `deals.deal_number` is unique as a backstop. Never derive it from the id or `max()+1`.
- **Editing deals** — at any status (BR-05); a finalized deal stays finalized. For a finalized deal `UpdateDealAction` (status read under a row lock) re-checks the quota for anything taken extra (`QuotaService::assertAvailable`), syncs terms through `SyncPaymentTermsAction` (paid terms locked), refuses a currency switch once a term is paid, snapshots only what changed (`DealSnapshot::captureEdit`) and adds new items to the material checklist. Payment terms are **synced by id** — never delete-and-recreate them (it would wipe paid status and proofs). `SyncPaymentTermsAction` (DealShow "Edit Terms" modal, reason required) restructures terms at any status; a paid/proven term can't be removed or re-priced (`PaymentTermLockedException`) and a `payment_term.restructured` summary is logged.
- **Doctors on a deal** — one or more: `deals.doctor_id` is the lead initiator (first picked), the others are in `deal_co_doctors` (`Deal::coDoctors()`, written by `SyncDealDoctorsAction`). Show them with `$deal->doctorNames()`; find a doctor's deals with `Deal::forDoctor($id)` (never `doctor_id` alone — every doctor's public link shows all their deals).
- **Catalog snapshot** — a deal keeps the catalog as agreed: `deals.package_name/package_price` and `deal_items.item_name/unit_price/requires_material`, written by `App\Support\DealSnapshot::capture()` on create, on draft edit and at finalize (frozen afterwards, except lines an edit adds or changes; price from the deal-currency column, never converted). Display agreed names via `$deal->packageLabel()` and `$item->pivot->item_name ?? $item->name`; the material checklist reads the snapshot. Editing a master package/item never changes an existing deal.
- **Invoices** — one PDF per payment term (`InvoiceController@download`, route `deals.invoice`, dompdf view `pdf/invoice.blade.php`). **No PPN line and no faktur pajak**; the amount is the term amount in the deal currency, as agreed. `IssueInvoiceAction` gives `INV-<deal number>-NN` once (per-deal counter `deals.last_invoice_number`, locked, never reused). Issuer details come from `App\Support\InvoiceSettings` (Settings → Invoice), never hardcoded.
- **Finalization** — `FinalizeDealAction` locks deal → package → items (`lockForUpdate`, fixed order) before the quota check; finalizing twice is a no-op.
- **Sponsors** — identified by `normalized_name` (unique; `Sponsor::normalizeName`). Resolve with `Sponsor::forCompanyName()`, never `firstOrNew(['company_name' => …])`.
- **Finalization → materials** — `DealObserver` fires `DealFinalized` when status goes `draft → finalized`; listener `GenerateMaterialDeadlines` (auto-discovered from `app/Listeners`, see `bootstrap/app.php` `withEvents`) creates one `material_deadlines` row per deal item with `requires_material = true`. Must stay **idempotent** — re-finalizing creates no duplicates.
- **Activity ledger** — `DealObserver`, `PaymentTermObserver`, `MaterialDeadlineObserver` write to `activity_logs` via `App\Support\ActivityLogger`. Creates log full attributes; updates log a `field => {old, new}` map from `getDirty()` (enums scalarized). Actions also log item-set changes (`ActivityLogger::logItemChanges`), asset upload/delete, proof upload/remove and sponsor PIC changes. Query-builder deletes/updates skip observers — log them explicitly. Never delete activity logs.
- **Reasons & notes** — justified changes (finalize, edit deal, mark paid, proof upload/remove, material received/due date, asset delete) take a required `ActivityContext` (reason + source person + channel; a blank reason throws). Actions wrap their work in `ActivityLogger::withContext($context, fn)`, which stamps every entry written inside — observers and listeners included. Livewire pages collect it via the `WithActivityReason` trait (`askReason('action', id)` → `<x-reason-modal>` → `confirmReason()`, whitelisted by `reasonActions()`); `DealForm` has it on the Summary step (required when editing). Notes (`notes` table, morph `deal`/`sponsor`, `Livewire\Notes\NotesPanel`, `AddNoteAction`) are **append-only** and log `note.added`. Sponsor-level entries use `ActivityLogger::logSponsor()` (`activity_logs.deal_id` is nullable).
- **Foreign keys** — `deals.doctor_id`, `deals.sponsor_id`, `activity_logs.deal_id`, `deal_items.item_id`, `material_deadlines.item_id` are `restrictOnDelete`. A migration that alters foreign keys must set `public $withinTransaction = false;` (SQLite rebuilds the table and ignores `PRAGMA foreign_keys` inside a transaction, so a drop could cascade).

## Conventions

- **Livewire 4 validation keys are camelCase** — rule keys must match the camelCase property (e.g. `doctorId`, not `doctor_id`). Livewire 4 does not snake_case rule keys. Mary inputs auto-bind errors from their `wire:model` name; set `error-field="..."` when the displayed error key differs (e.g. a confirm-password field showing the `password` error).
- **Money** — stored `DECIMAL(15,2)`. Every deal has a `currency` (`App\Enums\Currency`: IDR/USD) that applies to its final price, add-on prices and payment terms — **never converted** (BR-10). Display via `$deal->money($amount)` / `Money::format($amount, $currency)`: `Rp 1.000.000` or `USD 12,500.00`. Totals across deals are kept per currency (`Money::totals()` + `Money::formatTotals()`), never summed together. Catalog packages/items carry `default_price` (IDR) and `price_usd`; read the right one with `priceFor($currency)`. `<x-money-input currency="USD">` (or `currency="$currency"` to follow a Livewire property) switches prefix and separators. Dates stored `DATE`, shown `d M Y`.
- **`deals.package_id` and `material_deadlines.due_date` are nullable** — a deal may be custom-only; due dates are set by J4U after the checklist is generated.
- **Finalized deals are editable** (BR-05) with a required reason; they stay finalized, and paid terms stay locked.
- **Final price is authoritative** (BR-02) — the deal form fills it with package + checked add-on prices (`App\Support\DealPricing`) until J4U types a price (`DealForm::$finalPriceManual`); a typed or saved price is never recalculated. Payment-term amounts need not sum to it (BR-03).
- New behavior must be covered by feature tests, and Pint + PHPStan (level 7) must stay clean before a task is done. Never invent business rules, APIs, or schema — verify against `.context/srs.md`.
