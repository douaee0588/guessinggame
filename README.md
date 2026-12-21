# SYNKRA

SYNKRA is a native PHP and MariaDB platform for professional business onboarding, website customization and publication. The first business template supports coworking resources and customer reservations.

## Stack and prerequisites

- Windows with a compatible XAMPP installation (Apache 2.4, PHP 8.2+, MariaDB 10.4+)
- PHP extensions: PDO, PDO MySQL, OpenSSL, Fileinfo, and JSON
- A modern browser with JavaScript enabled; Cloudflare Turnstile requires an authorized hostname

No PHP or JavaScript framework is required. GSAP (standard no-charge license) is vendored locally under `assets/platform/vendor/`; the 3D renders and interior images under `assets/` are pre-rendered files.

## Local setup

1. Copy the project into `C:\xampp\htdocs\syynkra` or another Apache document root.
2. Start Apache and MariaDB in XAMPP.
   Quickest way on XAMPP for Windows (local only): double-click `installer-xampp.bat`. It uses the database named on the `DB_NAME=` line of `.env` (`synkra_v3` if that line is empty or missing, and then writes it), creates it if needed, and imports `install.sql`, `services_extension.sql`, `demo_data.sql` and `demo_services.sql`. It never changes an existing `DB_NAME`. Steps 3 and 4 below are the manual way.
3. Create an empty MariaDB database (default name: `plateforme_saas_v2`, `utf8mb4`), then import `database/install.sql` into that database. It installs the schema and the coworking category only; it contains no users, credentials, businesses or reservations. The script is safe to run again.
   Optional, local only: import `database/demo_data.sql` afterwards to get three demo accounts (`admin@synkra.test`, `owner@synkra.test`, `client@synkra.test`, password `SynkraDemo2026`) and two published coworking businesses. Never import it on a public server. Then import `database/demo_services.sql` (local only as well) to fill every service with its demo business: vehicles, Moroccan dishes, private chef, caftans, bikes, cooking class, desert tours, hammam, photo studio and private driver. Official SYNKRA address: `synkra7@gmail.com` (contact, sender of the e-mails, legal pages). To make it the SYNKRA administrator, sign up with it on the site, confirm the address, then import `database/admin_synkra.sql` (or run `php tools/grant-admin.php synkra7@gmail.com`).
   Optional: to add the extra services (reviews, favorites, promo codes, CRM, notifications, analytics, and the database for 30 more), back up the database, then run `php modules/tools/install.php` from the project root (or import `database/services_extension.sql` after `install.sql`). See [`modules/README.md`](modules/README.md).
4. Copy `.env.example` to a private file outside the document root, for example `C:\xampp\private\syynkra\.env`. Set `SYNKRA_ENV_FILE` in Apache/PHP if the private file is elsewhere. Fill in database, application URL, SMTP and Turnstile values. For local tests without SMTP, set `MAIL_TRANSPORT=log`: emails are written as `.eml` files under `private/mail/`. Set `PRIVATE_DOCUMENTS_PATH` to a directory outside the web root with permissions for Apache.
5. Restart Apache after changing environment configuration.
   To check email delivery, double-click `tester-mail.bat` (or run `php tools/test-mail.php you@example.com`): it shows which `.env` is read, whether `MAIL_PASSWORD` is filled (never its value) and the exact SMTP error. On XAMPP the SMTP certificate bundle is found automatically; set `MAIL_CA_FILE` if it is elsewhere.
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

For an existing database, take and verify a backup first, then import `database/install.sql`: it only creates missing tables (`CREATE TABLE IF NOT EXISTS`) and never deletes data.

To make an existing, verified account a SYNKRA administrator, run `php tools/grant-admin.php person@example.com` from a trusted command line (add `--revoke` to remove the role). The script refuses to run over HTTP. Administrators review business applications in SYNKRA Control (`/admin/`).

## Implemented areas

- Password-hashed shared authentication, email verification, reset links, CSRF checks, rate limits, Remember me, account settings and soft deletion.
- Professional enrollment, owner workspace, business drafts, verification submissions, resource/settings management, publication, lifecycle controls, analytics and a context-aware assistant.
- Database-backed coworking catalogue and reservation requests with availability checks, holds, status management and customer/owner views.
- Transactional email templates and delivery through configured SMTP.
- Published-site settings are separated from private drafts. Verification documents are stored outside the web root.

## Notes and limitations

- Use HTTPS and production-grade secrets before any public deployment. Localhost is accessible only on the same computer unless explicitly exposed.
- Third-party hosted fonts and Cloudflare verification need network access.
- Demonstration accounts and businesses live only in `database/demo_data.sql`, which is meant for local development.
- No payment processor or external AI provider is configured. The built-in assistant answers from a local knowledge base and reads live figures only for the signed-in owner (`assistant.php`).
- Known problems to fix and suggested improvements (in French): [`docs/PROBLEMES-ET-AMELIORATIONS.md`](docs/PROBLEMES-ET-AMELIORATIONS.md).
