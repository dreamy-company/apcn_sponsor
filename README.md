# APCN 2027 Sponsorship Deal Management

An internal single source of truth for the APCN 2027 J4U team to manage sponsorship agreements, available benefits, payments and sponsor materials. The application also provides tokenized, access-code-gated read-only views for doctors and sponsorship report recipients.

## Features

- Manage sponsorship items and packages, including prices, sharing types, quantities and quotas.
- Create a deal through a four-step wizard: initiation, package and items, payment terms, and review. Customize the package, add items and enter the negotiated final price.
- Finalize deals with quota checks; generate material checklists for applicable items and track payment and material status.
- Upload deal assets and payment proofs, download individual files or a ZIP of deal assets, and inspect the activity ledger.
- Review dashboards and sponsor records; manage doctor initiators and application users.
- Share a doctor's read-only portal or the sponsorship report using a tokenized link and the configured access code.

The latest catalog update incorporates the October 2026 guideline and unit-based item quotas. Finalized deals consume item quantities; package quotas count finalized deals. A shared inclusion with a null quantity does not consume item quota.

## Access and workflow

J4U users manage the catalog, deals and administrative screens. Doctor initiators may be non-login records and can review their deals through a shared portal. The current deal detail component is J4U-only; the older SRS description of authenticated doctor access should not be assumed to reflect current behavior.

The typical workflow is: prepare the catalog and doctor records → create and customize a draft deal → finalize it after quota validation → track payments, materials and files → review or share reports. The final price is entered manually, and payment term totals do not have to equal it.

## Technology

- PHP 8.3+, Laravel 13, Livewire 4 and Laravel Fortify, with passkeys and two-factor authentication support.
- Blade, Mary UI, Tailwind CSS, DaisyUI and Vite.
- MySQL for the project's configured environment; SQLite in memory for the default automated tests.

## Local setup

Prerequisites: PHP with the required Laravel and database extensions, Composer, Node.js and npm, and a running MySQL server. The project's example configuration targets MySQL 8 on Laragon without Docker.

1. Install dependencies and prepare the environment:

   ```sh
   composer install
   cp .env.example .env
   php artisan key:generate
   npm ci
   ```

2. Create an empty MySQL database named `apcn_sponsor`, or choose another name, and set the `DB_*` values in `.env` accordingly. Configure `ADMIN_NAME`, `ADMIN_EMAIL` and `ADMIN_PASSWORD` before seeding. If the password is blank, the seeder generates one and prints it once.

3. Run migrations, seed the catalog and administrator, and enable the public storage link:

   ```sh
   php artisan migrate --seed
   php artisan storage:link
   ```

   Demo doctors and an example deal are seeded only outside production when `ADMIN_SEED_DEMO_DATA=true`. The seeder initializes a shared public access code and report token if absent; configure an appropriate access code before sharing links. Re-seeding preserves existing public settings.

4. Start the application and asset server in separate terminals:

   ```sh
   php artisan serve
   ```

   ```sh
   npm run dev
   ```

   Open the URL shown by Artisan. For a production asset build, run `npm run build`.

## Testing

```sh
php artisan test
```

The default configuration uses in-memory SQLite. To verify against MySQL, create the separate `apcn_sponsor_test` database and adjust `phpunit.mysql.xml` for the local test credentials before running:

```sh
php artisan test --configuration=phpunit.mysql.xml
```

The test suite can modify the configured test database; never point it at production data. `composer test` additionally runs the project's formatting and static analysis checks.

## Documentation

- [Product requirements and technical documentation](docs/prd.html) — searchable English and Indonesian HTML reference covering product, business flow, architecture and current discrepancies. Open the file in a browser.
- [Catalog synchronization overview](docs/catalog-sync-before-after.html) — before/after reference for the catalog update.
- [Software requirements specification](.context/srs.md) and [development map](.context/development-map.md) — earlier requirements and workstream history. Where they differ from current behavior, follow the source code and reconcile the documentation.
- [Agent project guidance](AGENTS.md) — project conventions and working rules.

The GitHub Actions deployment workflow is defined in `.github/workflows/deploy.yml`; its server settings and secrets are environment-specific.
