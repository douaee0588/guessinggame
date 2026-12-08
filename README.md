# SYNKRA

SYNKRA is a native PHP and MariaDB platform for professional business onboarding, website customization and publication. The first business template supports coworking resources and customer reservations.

## Stack and prerequisites

- Windows with a compatible XAMPP installation (Apache 2.4, PHP 8.2+, MariaDB 10.4+)
- PHP extensions: PDO, PDO MySQL, OpenSSL, Fileinfo, and JSON
- A modern browser with JavaScript enabled; Cloudflare Turnstile requires an authorized hostname

No PHP or JavaScript framework is required. Three.js, GSAP and ScrollTrigger for the central platform visuals are vendored locally under `assets/`.

## Local setup

1. Copy the project into `C:\xampp\htdocs\syynkra` or another Apache document root.
2. Start Apache and MariaDB in XAMPP.
3. Create an empty MariaDB database (default name: `plateforme_saas_v2`, `utf8mb4`), then import `database/install.sql` into that database. It installs schema and the public coworking category reference row only; it contains no users, credentials, businesses or reservations.
   Optional: to add the extra services (reviews, favorites, promo codes, CRM, notifications, analytics, and the database for 30 more), back up the database, then run `php modules/tools/install.php` from the project root (or import `database/services_extension.sql` after `install.sql`). See [`modules/README.md`](modules/README.md).
4. Copy `.env.example` to a private file outside the document root, for example `C:\xampp\private\syynkra\.env`. Set `SYNKRA_ENV_FILE` in Apache/PHP if the private file is elsewhere. Fill in database, application URL, SMTP and Turnstile values. Set `PRIVATE_DOCUMENTS_PATH` to a directory outside the web root with permissions for Apache.
5. Restart Apache after changing environment configuration.
6. Open `http://localhost/syynkra/platform.php`.

Keep real `.env` files, database exports and business verification documents out of the project and source control. Gmail SMTP uses an App Password. Turnstile site and secret keys must belong to the development widget hostname. Mail and Turnstile are intentionally fail-closed when required configuration is missing.

## Main routes

- Central platform: `/platform.php`
- Shared sign-in and professional enrollment: `/login.php?theme=platform`
- Personal account: `/account.php?theme=platform` (business customer access preserves `business` context)
- Professional workspace: `/professional-workspace.php`
- Customer coworking catalogue: `/index.php`
- Published business site: `/site.php?business=<public-id>`
- Customer reservation history: `/reservations.php?business=<public-id>`
- Explicit customer enrollment: `/business-customer-enroll.php?business=<public-id>`
- SYNKRA Control: `/admin/`

Authentication and roles use the shared `users`, `user_roles` and session/token tables. Customer access is additionally scoped through `business_customers`: the global `client` role alone does not grant access to every business. Registration from a published business explicitly enrolls the new account only with that business; an existing account must sign in and submit the separate enrollment form. Passwords remain part of one shared SYNKRA identity. Owner and administrator access is assigned only by authorized provisioning or review flows.

For an existing database, first take and verify a logical database backup, then run `php database/business_customers_migration.php` from the project root. The repeat-safe migration adds the membership table and backfills only business/customer pairs evidenced by existing reservations. Backfilled `registered_at` values stay NULL because the original enrollment dates are unknown. Other accounts receive no inferred business memberships and must explicitly enroll. For a clean database, use the updated `database/install.sql`.

The CLI administrator provisioner is under `backend/cli/` and is restricted from HTTP access; run it only from a trusted command line following its prompts.

## Implemented areas

- Password-hashed shared authentication, email verification, reset links, CSRF checks, rate limits, Remember me, account settings and soft deletion.
- Professional enrollment, owner workspace, business drafts, verification submissions, resource/settings management, publication, lifecycle controls, analytics and a context-aware assistant.
- Database-backed coworking catalogue and reservation requests with availability checks, holds, status management and customer/owner views.
- Transactional email templates and delivery through configured SMTP.
- Published-site settings are separated from private drafts. Verification documents are stored outside the web root.

## Notes and limitations

- Use HTTPS and production-grade secrets before any public deployment. Localhost is accessible only on the same computer unless explicitly exposed.
- Third-party hosted fonts and Cloudflare verification need network access.
- The demonstration business and local accounts are not included by the schema installer. Provision test/demo data through the authorized application or CLI workflow.
- No payment processor or external AI provider is configured.
- Known problems to fix and suggested improvements (in French): [`docs/PROBLEMES-ET-AMELIORATIONS.md`](docs/PROBLEMES-ET-AMELIORATIONS.md).
