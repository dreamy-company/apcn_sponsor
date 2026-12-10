# SOFTWARE REQUIREMENTS SPECIFICATION (SRS)

## J4U Sponsorship Deal Management System (APCN 2027)

- **Document Version:** 2.1
- **Status:** In use (deal management, catalog, public portal, hardening Phases 0–3 implemented)
- **Source documents:** PRD v1.0 (approved for development), AGENTS.md, Sponsorship Visual & Technical Guideline (APCN2027_Catalog_V3016)
- **Last updated:** 2026-11-20

> **v2.1 changes:** admin-only login (doctors are non-login records with a public portal); public access-code gate; private file storage; BR-05 enforced server-side; payment terms synced by id; material due dates (FR-20); normalized sponsor identity; restrictive foreign keys; extended audit ledger. Superseded statements from v2.0 are corrected in place.

---

## 1. Introduction

### 1.1 Purpose

This document specifies the software requirements for the **J4U Sponsorship Deal Management System** — an internal web application that serves as the **Single Source of Truth (SSOT)** for all sponsor deals at the APCN 2027 event. It digitizes the previously manual process into a centralized flow: sponsor package cataloguing, deal customization by the organizing committee (**Tim J4U**) based on doctor lobbying, payment term tracking, monitoring of sponsor material deadlines (logos, videos, booth designs), and read-only sharing with doctors and stakeholders.

### 1.2 Scope

In scope:

- Master data management (items, packages, add-ons, quotas)
- Deal creation & customization (initiation, package selection, item modification, custom pricing, payment terms)
- Tracking & maintenance (material checklist with due dates, payment status with transfer proofs, deal assets, activity ledger)
- Admin dashboard and a public, access-code-gated doctor portal and sponsorship report
- Strict admin-only access to the application

Out of scope (future): sponsor self-service, invoicing/POS integration, notifications.

### 1.3 Definitions & Abbreviations

| Term | Definition |
|---|---|
| **Deal** | A negotiated sponsorship agreement between a sponsor company and the event (via a doctor). |
| **Tim J4U (J4U)** | Organizing committee; the only role that can log in. Full write access. |
| **Dokter (Doctor)** | Initiator record (`users.role = 'doctor'`). **Never logs in**; views their own deals read-only through a public link. |
| **Initiator** | The doctor who lobbied/brought in the sponsor. |
| **Sponsor** | A company. Identified by its normalized company name (see BR-07). |
| **Item** | A single sponsorship deliverable (e.g. "Booth 3x3m", "Industry Symposium"). May require material(s). |
| **Package (Tier)** | A base bundle of items (Diamond, Platinum, White Gold, …) with a default price and sponsor quota. |
| **Add-on** | A standalone item purchasable separately and attachable to a deal. |
| **PIC** | Person in Charge (sponsor contact). One per sponsor; the latest entered value wins. |
| **Material** | Sponsor asset due before/at the event (logo, video, booth design). |
| **Asset** | A file attached to a deal (contract, artwork, video). |
| **Transfer proof** | Bank transfer receipt attached to a payment term. |
| **Access code** | Single global code (`settings.public_access_code`) that unlocks the public portal and report. |
| **Activity Log** | Immutable audit trail of every change on a deal. |
| **IDR** | Indonesian Rupiah, the only currency supported. |

---

## 2. Overall Description

### 2.1 Product Perspective

Internal web application. Authentication is handled by **Laravel Fortify** (email/password, passkeys, 2FA, password reset). There is **no self-registration and no email verification**: administrator accounts are created by another administrator and are pre-verified. The UI is full-page Livewire 4 components with **Mary UI on daisyUI v5** and Tailwind v4 (APCN 2027 Design System).

### 2.2 User Roles

| Role | Capabilities |
|---|---|
| **Tim J4U** (`users.role = 'j4u'`) | The only role that can authenticate. Full CRUD on master data, deals, payment terms, materials, assets, doctors and administrators. One-way finalization of deals. |
| **Dokter** (`users.role = 'doctor'`) | Non-login record (name, phone, `public_token`). Read-only view of their own deals at `/d/{public_token}` after entering the access code. Login attempts are rejected even with credentials. |
| **Public report viewer** | Anyone holding the report link `/report/{token}` and the access code; read-only sponsorship overview. |

### 2.3 Operating Environment

| Aspect | Dev (current) | Production target |
|---|---|---|
| Backend | Laravel 13.x, PHP 8.3 | Laravel 13.x, PHP 8.3 |
| Frontend | Livewire 4 + Mary UI / daisyUI v5 + Tailwind v4 | Same |
| Database | **MySQL 8.0.30** (via Laragon) | MySQL 8.x |
| Web server | Laragon (Apache/Nginx) or `php artisan serve` | Nginx + PHP-FPM on a VPS |
| Deployment | — | GitHub Actions on push to `main`: build, rsync (excluding `storage/`), migrate, `uploads:make-private`, caches |
| Tests | In-memory SQLite (default, fast) **and** MySQL via `phpunit.mysql.xml` | Both |

> **Deviations from PRD v1.0:** (1) the PRD recommended Laravel 11 + Livewire 3 — the actual stack is **Laravel 13 + Livewire 4 + Mary UI/daisyUI + Fortify**; (2) the PRD recommended Docker + PostgreSQL/MySQL — the project runs on **MySQL 8 without Docker**; (3) the PRD had doctors log in — doctors are **non-login records with a public read-only portal**.

### 2.4 Design & Implementation Constraints

- `id` (bigint auto-increment) primary keys; foreign keys named `<table>_id`.
- Money stored as `DECIMAL(15,2)`; displayed as `Rp 1.000.000` (dot thousands separator).
- All dates stored as `DATE`; timestamps as `TIMESTAMP`.
- PHP code formatted with Pint; static analysis via Larastan at level 7.
- Domain logic lives in **Actions** (`app/Actions/<Area>/`) wrapped in `DB::transaction`; UI state lives in Livewire components; no business logic in Blade views.
- Uploaded files live on the **private** `local` disk (`storage/app/private`) and are only served through authorized download actions.

---

## 3. Functional Requirements

Requirements are tagged **FR-<n>**. Priority: **M** (must), **S** (should), **C** (could). Status reflects the current implementation.

### 3.1 Authentication & Authorization

| ID | Priority | Status | Requirement |
|---|---|---|---|
| FR-01 | M | Done | The system shall authenticate administrators via Fortify (email + password, with optional passkeys and 2FA). There is no self-registration and no email verification. |
| FR-02 | M | Done | The system shall distinguish roles via `users.role` (`j4u` / `doctor`, enum `App\Enums\UserRole`). Only `j4u` can log in (`Fortify::authenticateUsing`). |
| FR-03 | M | Done | Every authenticated route (app and settings) shall require `role:j4u` (`App\Http\Middleware\EnsureUserRole`). The middleware is registered as Livewire persistent middleware so it is re-applied on every `/livewire/update` request. |
| FR-04 | M | Done | Any authenticated non-J4U session shall receive HTTP 403 on every app and settings page. |
| FR-05 | M | Done | Doctors shall view only their own deals, read-only, at `/d/{public_token}` once the access code is entered (see FR-31). |
| FR-06 | M | Done | Unauthenticated users shall be redirected to the login page for all app routes. |

### 3.2 Master Data Management (Module 1)

| ID | Priority | Status | Requirement |
|---|---|---|---|
| FR-07 | M | Done | The system shall store **items** (`items`): name, type (category), sharing (`App\Enums\ItemSharing`), quota (units, nullable = unlimited), default price (nullable = quote on request), `requires_material`. |
| FR-08 | M | Done | The system shall store **packages** (`packages`): name, `default_price`, quota (sponsors). A package relates many items via `package_item` with a `quantity` per item (NULL = shared inclusion). |
| FR-09 | S | Done | The system shall provide J4U CRUD screens for items and packages. Items/packages/sponsors/doctors referenced by deals cannot be deleted (application check **and** restrictive foreign keys). |

### 3.3 Deal Management (Module 2)

| ID | Priority | Status | Requirement |
|---|---|---|---|
| FR-10 | M | Done | The system shall generate a unique `deal_number` automatically on creation: `J4U-<year>-NNNN`, where NNNN is the deal's auto-increment id (race-free). |
| FR-11 | M | Done | The **initiation form** shall capture: one or more doctors (the first is the lead initiator; may be created inline), sponsor company name, sponsor PIC name, PIC contact. Existing sponsors are suggested while typing; a matching name (BR-07) shows which sponsor the deal is filed under and prefills an empty PIC. |
| FR-12 | M | Done | The form shall let J4U select a base package, whose items are pre-checked with the tier quantities; changing the package rebuilds the item list and updates the calculated final price (BR-02). |
| FR-13 | M | Done | J4U shall be able to **remove base package items** (uncheck) and **add add-on items**, each add-on with a quantity and an optional custom price. Item ids and quotas are validated against the database, never trusted from the client. |
| FR-14 | M | Done | The final price (IDR) is filled with the **calculated total** — package default price + the price of every checked add-on — and follows package/add-on changes, with a price breakdown shown under it. J4U may type a **custom final price** instead (flat-priced or discounted deals); from then on it is kept as typed, and "Use calculated total" makes it follow the items again. |
| FR-15 | M | Done | The **payment terms configurator** shall allow an arbitrary number of terms (description, due date, amount), added/removed dynamically. On edit, terms are **synced by id**: existing terms keep their paid status and transfer proof; removed terms are deleted together with their proof file and logged. |
| FR-16 | M | Done | Deal creation/update shall be atomic (`CreateDealAction` / `UpdateDealAction` in `DB::transaction`). |
| FR-17 | M | Done | Deals shall have status `draft` or `finalized` (enum `App\Enums\DealStatus`); only a finalized deal is considered confirmed. |
| FR-18 | M | Done | Deal item composition is stored in the `deal_items` pivot (`is_addon`, `custom_price`, `quantity`), typed by `App\Models\DealItem`. One row per (deal, item). |
| FR-32 | M | Done | Finalization (`FinalizeDealAction`) shall be the authoritative quota check: the deal, its package and its quota-limited items are locked `FOR UPDATE` so concurrent finalizations cannot oversell; finalizing an already-finalized deal is a no-op. |

### 3.4 Tracking & Maintenance (Module 3)

| ID | Priority | Status | Requirement |
|---|---|---|---|
| FR-19 | M | Done | **Material checklist generation:** when a deal becomes `finalized`, one `material_deadlines` row is created per deal item with `requires_material = true` (event `DealFinalized` → listener `GenerateMaterialDeadlines`). Idempotent; unique per (deal, item). |
| FR-20 | M | Done | J4U shall be able to set or clear a pending material's `due_date` inline on the deal page (`SetMaterialDueDateAction`) and mark it `received` (with `received_at`). |
| FR-21 | M | Done | **Payment tracker:** J4U shall toggle a payment term from `pending` to `paid` (`MarkPaymentTermPaidAction`) and attach/replace/remove a transfer proof (jpg, jpeg, png, webp, pdf). |
| FR-22 | M | Done | **Activity ledger:** creates/updates of `Deal`, `PaymentTerm`, `MaterialDeadline` (observers) plus: payment-term deletion, item-set changes (`deal.items_updated`, before/after labels), asset upload/delete, transfer proof upload/remove, sponsor PIC changes (`sponsor.updated`) and sponsor merges (`sponsor.merged`). |
| FR-34 | M | Done | **Notes:** J4U shall add notes to each section of a deal (General, Items, Assets, Payment Terms, Materials) and to a sponsor, recording the text, the source person (e.g. "Dr. Oriza") and the channel (WhatsApp, Email, Phone, Meeting, Other). Notes are **append-only** (BR-08) and each one writes a `note.added` ledger entry. Component `Notes\NotesPanel`, `AddNoteAction`. |
| FR-35 | M | Done | **Reason for change:** finalizing, editing a deal, marking a term paid, uploading/removing a transfer proof, marking a material received, changing a material due date and removing an asset require a reason (with optional source + channel), entered in a modal or on the wizard's Summary step (BR-09). Creating a deal and uploading assets accept an optional remark. The deal page shows the ledger newest first with reasons and a section filter; the sponsor page shows the combined ledger of the sponsor and its deals. |
| FR-33 | S | Done | J4U shall attach **assets** to a deal (deal page, sponsor page or wizard): max 50 MB each; allowed extensions pdf, doc(x), xls(x), ppt(x), csv, txt, jpg, jpeg, png, webp, gif, ai, eps, psd, zip, rar, mp4, mov. Files are stored privately with a random name; download singly or as a zip. |

### 3.5 Dashboard, Portal & Reports (Module 4)

| ID | Priority | Status | Requirement |
|---|---|---|---|
| FR-23 | M | Done | A deal list page (`DealList`) shall list all deals with search (sponsor name) and status filter. |
| FR-24 | M | Done | A deal summary page (`DealShow`) shall show: status, final price, payment progress, material progress, deal details (company, PIC, doctor), item composition, payment terms with proofs, material checklist with due dates, assets, and the activity log. |
| FR-25 | M | Done | J4U shall be able to finalize a draft deal from the summary page and to mark payments/materials there. A finalized deal can still be edited (BR-05). |
| FR-26 | S | Done | Admin dashboard with aggregate statistics (total committed value, deals by status, payments, materials), recent deals, the public report link (regenerable) and the access code setting. |
| FR-31 | M | Done | **Public access gate** (`App\Support\PublicAccess`): the doctor portal, sponsorship report and per-sponsor report unlock only after the access code is entered. The unlock lives in the server session (hash of the code), never in a client-writable property; attempts are rate limited (5/min per IP); changing the code locks all existing sessions. Transfer proofs are downloadable from the portal/report only in an unlocked session and only for that doctor's/sponsor's deals. |

### 3.6 User Management (Module 5)

| ID | Priority | Status | Requirement |
|---|---|---|---|
| FR-27 | M | Done | J4U-only administrator management (`/users*`) listing administrators with search (name/email) and edit/delete actions. |
| FR-28 | M | Done | J4U can create administrators (name, email, password with confirmation). Accounts are created pre-verified. Doctors are managed separately under `/doctors` (name, phone, public link). |
| FR-29 | M | Done | J4U can edit administrators (name, email) and reset passwords; a blank password keeps the current one. Roles are not editable. |
| FR-30 | M | Done | Safety guards: an administrator cannot delete their own account from the user list; the **last** administrator cannot delete their account from Settings; doctors/sponsors/items with deals cannot be deleted. |

---

## 4. Data Requirements

### 4.1 Entity-Relationship Model

```
users (id, name, role [j4u|doctor], email?, password?, phone?, public_token? UNIQUE, ...auth columns)
  └─< doctor_id                                    (RESTRICT on delete)
sponsors (id, company_name, normalized_name UNIQUE, pic_name, pic_contact)
  └─< sponsor_id                                   (RESTRICT on delete)
packages (id, name, default_price, quota?)
  └─< package_id (nullable)                        (SET NULL on delete)
items (id, name, type?, sharing?, quota?, default_price?, requires_material)
package_item (package_id, item_id, quantity?)      UNIQUE (package_id, item_id)
deals (id, deal_number UNIQUE, doctor_id, sponsor_id, package_id?, final_price, status [draft|finalized] INDEX)
deal_items (deal_id, item_id, is_addon, custom_price?, quantity?)   UNIQUE (deal_id, item_id); item_id RESTRICT
payment_terms (id, deal_id, description, due_date, amount, status [pending|paid] INDEX, proof_disk?, proof_path?, proof_original_name?, proof_size?)
material_deadlines (id, deal_id, item_id, material_name, due_date?, status [pending|received] INDEX, received_at?)  UNIQUE (deal_id, item_id); item_id RESTRICT
deal_assets (id, deal_id, disk, path, original_name, name?, mime_type?, size, uploaded_by_id?)
activity_logs (id, deal_id?, sponsor_id?, user_id?, action, details JSON, reason?, source_person?, channel?, created_at)   deal_id, sponsor_id RESTRICT
notes (id, notable_type [deal|sponsor], notable_id, section, body, source_person?, channel?, user_id?, created_at)   -- append-only
settings (id, key UNIQUE, value?)   -- public_access_code, report_public_token
```

### 4.2 Schema Notes

- `deals.package_id` is **nullable** — a deal may be built from custom items only.
- `material_deadlines.due_date` is **nullable**: set by J4U after the checklist is generated (FR-20).
- `deal_items` uses the pivot model `App\Models\DealItem` so `is_addon` (boolean) and `custom_price` (decimal:2) are cast.
- `package_item.quantity` / `deal_items.quantity` hold deliverable units (booths, registrations, sessions). `NULL` = a shared inclusion that consumes no quota.
- Item `quota` is consumed in the item's own unit (sum of finalized `deal_items.quantity`); package `quota` is counted in sponsors (one finalized deal = one slot). Drafts never reserve quota.
- `sponsors.normalized_name` is maintained by the `Sponsor` model on save and is nullable at the schema level only to avoid a table rebuild on SQLite.
- Deletes never cascade into deals or the audit ledger: `deals.doctor_id`, `deals.sponsor_id`, `activity_logs.deal_id`, `deal_items.item_id`, `material_deadlines.item_id` are **RESTRICT**. Rows owned by a deal (items, terms, materials, assets) still cascade with the deal.
- File columns (`deal_assets.disk`, `payment_terms.proof_disk`) are `local` (private) for all new uploads; `php artisan uploads:make-private` migrates legacy `public` files (run automatically on deploy).
- `activity_logs.details` is a JSON object; for updates it is a `field => {old, new}` map; for creates it mirrors the model attributes. `created_at` only.

### 4.3 Enumerations (PHP backed enums)

| Enum | Values |
|---|---|
| `App\Enums\UserRole` | `j4u`, `doctor` |
| `App\Enums\DealStatus` | `draft`, `finalized` |
| `App\Enums\PaymentStatus` | `pending`, `paid` |
| `App\Enums\MaterialStatus` | `pending`, `received` |
| `App\Enums\ItemSharing` | `sole`, `co`, `shared`, `rotating` |

---

## 5. Business Rules

1. **BR-01 — Access:** Only J4U administrators log in and write. Doctors and report viewers are read-only through the public, access-code-gated pages.
2. **BR-02 — Customization:** A deal's item set may diverge from its base package (removals + add-ons). The agreed `final_price` is authoritative and is the stored value. In the deal form it defaults to the calculated total (package default price + checked add-on prices) until J4U types a different price; a typed price is never overwritten by item changes. Opening a saved deal never recalculates its price — it only follows the items again while it still equals their total. *(v2.2: previously the final price was always entered manually.)*
3. **BR-03 — Payment terms:** The sum of all term amounts need not equal the final price.
4. **BR-04 — Material checklist:** Generated once per item at finalization; never auto-removed; re-finalizing creates no duplicates.
5. **BR-05 — Finalization:** Only a finalized deal triggers material generation and consumes quota. Editing is allowed at any status, with a reason; editing a finalized deal keeps it finalized. `UpdateDealAction` then re-checks the quota for anything taken extra, keeps paid/proven terms and agreed catalog values locked, refuses a currency change once a term is paid, and adds new items to the material checklist (removed items keep their row, BR-04). *(Changed Dec 2026; finalized deals were previously immutable.)*
6. **BR-06 — Audit:** Every create/update (and the deletions listed in FR-22) is logged with actor and timestamp. Activity logs are never deleted; the database refuses deletes that would cascade into them.
7. **BR-07 — Sponsor identity:** A sponsor is identified by its normalized company name (lower case, punctuation and extra spaces ignored: "PT. Kalbe  Farma" = "pt kalbe farma"). A new deal for a matching name is filed under the existing sponsor, which keeps its original display name; its PIC is refreshed to the latest values entered (logged).
8. **BR-08 — Notes are append-only:** a note is never edited or deleted; a correction is a new note. Notes are internal and never shown on the public pages.
9. **BR-09 — Every justified change says why:** the changes listed in FR-35 cannot be saved without a reason. The reason, source person and channel are stamped on every ledger entry the change writes — including entries written by observers and by the `DealFinalized` listener — via `ActivityLogger::withContext()`. Actions take a non-null `ActivityContext`, whose constructor refuses a blank reason, so the rule holds outside the UI too. A sponsor with notes or ledger entries is never auto-deleted when its last deal moves to another company.
10. **BR-10 — Currency:** a deal is priced in the currency of the sponsor proposal, IDR or USD (`deals.currency`). The final price, add-on prices and payment-term amounts are all in that currency and are never converted. The catalog holds both proposal prices (`default_price` IDR, `price_usd` USD); the deal form takes the price in the deal's currency, and switching currency re-prices the lines from the catalog. Dashboards and reports show totals per currency side by side.

---

## 6. External Interface Requirements

### 6.1 User Interface

- Full-page Livewire 4 components with Mary UI (`<x-button>`, `<x-input>`, `<x-card>`, …) and plain daisyUI markup; `resources/css/app.css` is the single source of design tokens (no hardcoded hex in Blade/JS).
- Money displayed as `Rp 1.000.000`; dates as `d M Y`; statuses shown as `badge badge-soft` badges.
- Validation error keys in Livewire components match **camelCase property names** (Livewire 4 does not snake_case rule keys).

### 6.2 API / CLI

- No public REST API. Internal endpoints are Livewire full-page/component actions.
- Artisan commands: `catalog:backfill-quantities` (copy tier quantities onto existing deals), `uploads:make-private` (move legacy public uploads to private storage; dry run unless `--force`).

---

## 7. Non-Functional Requirements

| ID | Category | Requirement |
|---|---|---|
| NFR-01 | Security | Passwords hashed; 2FA + passkeys via Fortify; admin-only RBAC on every authenticated route and Livewire update; access-code gate with rate limiting and server-side session state; uploads whitelisted and stored outside the web root. |
| NFR-02 | Data integrity | Multi-table writes inside `DB::transaction`; unique `deals.deal_number`, `sponsors.normalized_name`, (deal, item) and (package, item) pairs; restrictive foreign keys toward deals and the ledger; row locks on finalization. |
| NFR-03 | Performance | Lists eager-load relations; quota lookups are grouped queries (the deal form does not issue one query per catalog row); indexes on foreign keys and the `status` columns of deals, payment terms and materials. Sized for hundreds of deals. |
| NFR-04 | Maintainability | Actions/DTO pattern; Larastan level 7 clean; Pint formatting; observers for cross-cutting audit behavior. |
| NFR-05 | Usability | Reactive forms; dynamic payment-term rows; sponsor suggestions; confirm dialogs on destructive/finalizing actions. |
| NFR-06 | Testability | Feature tests on in-memory SQLite and MySQL (`phpunit.mysql.xml`) cover RBAC, public access gate, deal workflow and edit safety, quotas, uploads, material generation, audit logging and schema integrity (200 tests). |
| NFR-07 | Operability | Deploys never sync `storage/` (runtime uploads, logs, sessions survive every deploy); migrations that alter foreign keys run outside a transaction so SQLite's table rebuild cannot cascade. |

---

## 8. Behavior Specifications (Logic Hooks)

### 8.1 DealFinalized → GenerateMaterialDeadlines

**Trigger:** `Deal.status` transitions `draft → finalized` (via `DealObserver::updated` → `event(new DealFinalized($deal))`), inside the `FinalizeDealAction` transaction.

**Action:** for each `deal_items` row whose item has `requires_material = true` and no existing `material_deadlines` row for `(deal_id, item_id)`, insert `MaterialDeadline(deal_id, item_id, material_name = item.name [× quantity], due_date = null, status = pending)`.

**Idempotency:** skipped per item in code and enforced by the unique (deal_id, item_id) index.

### 8.2 Activity Logging

`DealObserver`, `PaymentTermObserver`, `MaterialDeadlineObserver` record `<model>.created` (attributes) and `<model>.updated` (`{field: {old, new}}`, enums scalarized); `PaymentTermObserver` also records `payment_term.deleted`. Actions and helpers record `deal.items_updated`, `deal.asset_uploaded`, `deal.asset_deleted`, `payment_term.proof_uploaded`, `payment_term.proof_removed`, `sponsor.updated`, and the sponsor migration records `sponsor.merged`. Actor = `auth()->id()` (null for system actions). The deal page renders every `{old, new}` pair. Entries written inside `ActivityLogger::withContext($context, fn)` also store `reason`, `source_person` and `channel` (BR-09); `note.added` stores the note text as its reason. Sponsor-level entries (`ActivityLogger::logSponsor`) have `sponsor_id` and no `deal_id`.

### 8.3 Public Access Gate

`PublicAccess::attempt()` checks the code against `settings.public_access_code` (timing-safe), rate limited per IP; on success it stores an HMAC of the current code in the session under the gate key (`public_portal_unlocked` / `public_report_unlocked`). `PublicAccess::isUnlocked()` re-validates that HMAC against the current code on every request.

---

## 9. Acceptance Criteria (Definition of Done)

| # | Criterion | Status |
|---|---|---|
| AC-1 | Tim J4U can build a package from multiple items. | **Done** (FR-09), `CatalogTest`, `CatalogGuidelineTest`. |
| AC-2 | J4U can create a new deal, override default package price, add add-ons, and freely set payment terms. | **Done** (FR-10…FR-18), `DealWorkflowTest`, `DealWizardTest`. |
| AC-3 | After a deal is finalized, the material checklist is generated automatically. | **Done** (FR-19), `DealMaterialGenerationTest`. |
| AC-4 | A doctor can **only** view the deals they are on (lead or co-doctor), read-only, through their public link and the access code. | **Done** (FR-05, FR-31), `PublicDoctorPortalTest`, `AccessHardeningTest`. |
| AC-5 | Every save/change by J4U on deal details is reflected in the Activity Log history. | **Done** (FR-22), `ActivityLogTest`, `DealIntegrityTest`. |
| AC-6 | Deals can be edited at any status; editing a finalized deal never loses payment status or proofs. | **Done** (BR-05, FR-15), `DealEditSafetyTest`. |
| AC-8 | Notes can be added per deal section and per sponsor, cannot be edited or deleted, and justified changes are refused without a reason, which then appears in the Activity Log. | **Done** (FR-34, FR-35, BR-08, BR-09), `NotesAndActivityReasonTest`. |
| AC-7 | Uploaded files are not reachable from the web and only whitelisted types are accepted. | **Done** (FR-33, FR-31), `UploadSecurityTest`. |

---

## 10. Traceability Matrix (Requirement → Implementation)

| Artifact | Location |
|---|---|
| RBAC middleware | `app/Http/Middleware/EnsureUserRole.php` (`role` alias in `bootstrap/app.php`; Livewire persistent middleware in `AppServiceProvider`) |
| Login restriction | `app/Providers/FortifyServiceProvider.php` (`authenticateUsing`) |
| Public access gate | `app/Support/PublicAccess.php`, `app/Livewire/Public/` |
| Routes | `routes/web.php`, `routes/settings.php` |
| Enums | `app/Enums/` |
| Models | `app/Models/` (`Sponsor`, `Item`, `Package`, `PackageItem`, `Deal`, `DealItem`, `DealAsset`, `PaymentTerm`, `MaterialDeadline`, `ActivityLog`, `Setting`, `User`) |
| DTOs | `app/DTOs/` |
| Actions | `app/Actions/Deal/` (create, update, finalize, payments, proofs, assets, materials), `app/Actions/Catalog/`, `app/Actions/Doctor/`, `app/Actions/User/` |
| Services | `app/Services/` (`QuotaService`, `DashboardService`, `SponsorshipReportService`, `DealAssetArchiver`) |
| Observers / Event / Listener | `app/Observers/`, `app/Events/DealFinalized.php`, `app/Listeners/GenerateMaterialDeadlines.php` |
| Audit helper | `app/Support/ActivityLogger.php` |
| Commands | `app/Console/Commands/` (`BackfillDealQuantities`, `MakeUploadsPrivate`) |
| Catalog data | `database/seeders/SponsorCatalogSeeder.php` |
| Deployment | `.github/workflows/deploy.yml` |
| Tests | `tests/Feature/` |

---

## 11. Open Items / Known Gaps

1. ~~**Edit-after-finalize**~~ is now possible (BR-05).
2. **Single global access code** for all doctors and the report; per-doctor codes are a possible future enhancement.
3. **Sponsor merges** are automatic only for names that normalize identically; different legal names of the same group (e.g. "PT Kalbe Farma" vs "Kalbe Group") remain separate sponsors.
4. **Production checks after deploying the hardening work:** confirm legacy uploads were moved by `uploads:make-private`, replace the default access code, and review any doctor-role accounts that have an email but no `public_token` (left over from the former self-registration).

---

## 12. Glossary (Indonesian terms)

- **Termin** — installment/payment term.
- **DP (Uang Muka)** — down payment.
- **Bukti transfer** — bank transfer receipt (transfer proof).
