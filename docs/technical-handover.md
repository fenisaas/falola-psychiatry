# Technical handover

## Application and local development

The public site and the private `/admin` workspace are Laravel 13 with Blade, Alpine, Tailwind 4, and Vite 8. The release image uses PHP 8.5 with Apache and Node 22 for the build. MySQL 8.4 is the production database. SQLite is supported for local development and tests.

For an isolated local environment, install locked PHP dependencies with Composer and frontend dependencies with `npm ci`. Start from `.env.example`, create a local SQLite file, and set `APP_ENV=local`, `DB_CONNECTION=sqlite`, and `DB_DATABASE` to the absolute path of that file. Run `php artisan key:generate --no-interaction` and `php artisan migrate --no-interaction`. The interactive `php artisan admin:create-owner` command can create a synthetic local account. Build assets with `npm run build` and start the application using `php artisan serve --host=127.0.0.1 --no-interaction`. Use synthetic media and content.

Use `vendor/bin/phpunit` for the SQLite suite. For MySQL, use a disposable MySQL test database and a local copy of `phpunit.xml` with the MySQL connection and test schema name. Provide host, port, username and password through the local environment and leave `DB_URL` empty. Run `vendor/bin/phpunit --configuration phpunit.mysql.xml` against that local configuration. Keep it untracked and run it serially against the chosen database. The test suite rebuilds the selected database. Run the frontend build before browser tests, then check Pint, route caching, and Git diff whitespace.

## Release and operational documentation

- [Phase 6 acceptance and deliverables index](phase-6-acceptance.md)
- [Production deployment checklist and rollback](phase-6-deployment-checklist.md)
- [Easypanel configuration and startup](easypanel-deployment.md)
- [First production Owner registration](initial-owner-registration.md)
- [Client administration guide](client-administration-guide.md)
- [Practice verification checklist](practice-verification.md)

`Dockerfile` builds the frontend and installs production Composer dependencies. The entrypoint checks the exact private volume mount, launches release preparation as `www-data`, and starts Apache on port 80 only after release preparation succeeds. MySQL initialization uses a database-scoped named lock. The registry in `config/cms.php` imports missing modules into the CMS revision tables. Repeat release preparation preserves existing accounts, revisions, and media. The production image installs bcmath, GD with JPEG, PNG, WebP support, intl, mbstring, PDO MySQL, and zip. Runtime storage and `bootstrap/cache` need write access. Keep `storage/app/private` on the existing named volume.

The user interface uses the administrator guard and private sessions. Public routes are stateless for sessions. `/live` checks whether Laravel can respond. `/up` also checks production configuration, MySQL, required schema and published settings, storage and assets, and the confirmed telephone and Tebra records. First-Owner onboarding is independent of readiness and reported in the private release log. Use the last release stage to narrow startup failures. The app uses the canonical HTTPS `APP_URL` for optional password recovery links. Verify proxy routing, HTTPS cookies, and client IP behavior on Easypanel before release.

## Ownership and storage

| Area | Authority and references |
| --- | --- |
| Shared branding, navigation and footer wording | [Website Settings](website-settings.md) |
| Practice factual contact information and telephone recovery | [Contact & Office Information](contact-information.md) |
| Tebra destinations and scheduler presentation | [Appointment Integration](appointment-integration.md) |
| Page-specific content, headings, and office imagery | Homepage, About, [individual service pages](individual-service-editor.md), and [practice page editors](practice-page-editors.md) |
| Collection items and order | [Testimonials](testimonials-management.md) and [Accepted Insurance](accepted-insurance-management.md) |
| Uploaded bytes, defaults, usage and deletion journal | [Media Library](media-library.md) |

The telephone and Tebra use independent authenticated handoffs. A pending record suppresses fallback until MySQL can confirm the current publication. Preserve the stable `APP_KEY` and both signed records with the private media volume. Back up the MySQL schema and data, the volume, and configuration secrets as a coordinated release set. Use an isolated restore rehearsal before reopening traffic. The intended deployment has one App replica. Shared locking and supported storage semantics need separate validation before adding replicas.

SEO Management and Google Reviews Integration are excluded. Existing page metadata and indexing behavior remain in place. The current Laravel release serves `robots.txt`. It has no application sitemap, while the audit describes sitemaps offered by the legacy platform.
