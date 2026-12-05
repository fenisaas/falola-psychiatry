# Falola Psychiatry Practice on Easypanel

**Routine release** — Push the code to the configured repository branch, select **Deploy** in Easypanel, then check the deployment output, open `/up`, and verify the website and admin sign-in page. The release runs automatically inside the App service.

## One-time Easypanel setup

1. Use an **App** service for the existing website with **GitHub** or **Git** as its source. Set the build path to the repository root. Select the **Dockerfile** builder with `Dockerfile` as its file. Leave the start command at the image default so the release entrypoint runs. The build installs production PHP dependencies and compiles the public and admin assets and fonts.
2. Keep the existing **MySQL** service and database. Use the **internal** host and port from its Credentials tab. Use the application database user with permissions for pending migrations and application reads and writes. Keep MySQL private. MySQL 8.4 with InnoDB is the tested baseline.
3. Add an App **Volume** named `falola-media` mounted at **`/var/www/html/storage/app/private`**. Reuse this volume on replacements and rebuilds. The image checks the exact mount and verifies access as `www-data` before serving the website. Leave source code, `public/`, `public/build/`, and `bootstrap/cache/` in the image. Runtime caches and compiled Blade views can be regenerated.
4. Attach the production domain and enable HTTPS. Set its destination to internal **HTTP on port 80**. Use **`/up`** for the image and platform readiness check. Allow the image startup grace period for migrations and initialization. If the hosting platform supports a separate liveness check, use **`/live`** for that check. Keep one App replica on a server with a local media volume. A future multi-node deployment needs shared storage with consistent atomic rename, directory sync and shared locks for the independent telephone and Tebra files.

[Easypanel App service](https://easypanel.io/docs/services/app) · [Easypanel MySQL service](https://easypanel.io/docs/services/mysql)

If an existing container holds uploads outside the named volume, arrange a provider-assisted copy of the private directory before replacing the container. Preserve the database and relative file paths. If the old deployment mounted all of `storage/`, copy its `app/private/` contents into the new mount and verify that existing photos load before retiring the old volume.

### Environment variables

Enter these in the App service **Environment** panel. Use existing production values for the application key, database credentials and integrations.

| Setting | Value |
| --- | --- |
| `APP_ENV`, `APP_DEBUG`, `SESSION_SECURE_COOKIE` | `production`, `false`, `true` |
| `APP_MAINTENANCE_DRIVER` | `file` (the default), so checking maintenance mode is independent of MySQL. |
| `APP_URL`, `APP_KEY` | The site's canonical HTTPS URL and existing Laravel encryption key. For a new installation, use a securely generated Laravel `base64:` key. Preserve the key in the secret store and backup. |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | `mysql` and the existing MySQL service values. Set all six values explicitly. Use the internal host and port, normally `3306`, and the password assigned to the application database user. |
| `DB_URL`, `DB_SOCKET` | Leave both unset. The application uses the explicit MySQL TCP settings above. |
| `SESSION_DRIVER`, `CACHE_STORE` | Recommended `database` for both so overlapping deployments share sessions and rate limits. Production automatically uses database sessions if the supplied session driver is `cookie` or `array`. If set, `SESSION_CONNECTION`, `DB_CACHE_CONNECTION` and `DB_CACHE_LOCK_CONNECTION` must be `mysql`. |
| `CMS_MEDIA_DISK` | `local`. Keep Laravel's default storage path, `/var/www/html/storage`. |
| `ADMIN_PASSWORD_RESET_ENABLED`, `MAIL_MAILER` | Optional email password recovery uses `true` and `smtp`. |
| `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | Optional password recovery requires working SMTP credentials and a verified sender. Set `MAIL_SCHEME` if your mail provider requires a specific scheme. |

Preserve existing `TEBRA_` settings for the initial [Appointment Integration](appointment-integration.md) import. Published CMS revisions control later changes. Keep secrets in the panel and out of repository files and log excerpts.

### First Owner

Prepare an approved hash-only authorization in the release, then open `/admin/register` after deployment. Create the first Owner in the browser and confirm that registration closes permanently. This uses the established code delivery workflow, with no onboarding environment settings, email delivery, or production terminal steps. [First production Owner registration](initial-owner-registration.md)

## What runs automatically on each deployment

1. The entrypoint verifies the exact private media mount. The release validates the production settings and effective MySQL driver, checks the built assets and runtime directories, and writes, reads and removes a private test file as the web server user.
2. It waits for MySQL with bounded retries, acquires a named lock scoped to the database, and applies pending forward migrations.
3. It checks the migrated schema and initializes missing CMS modules from the registry. Existing published revisions, drafts, revision history, users, settings and media are preserved.
4. It reconciles the two independent private handoff records against the published Tebra and practice telephone revisions, imports or revokes the optional Owner registration authorization, and verifies CMS readiness. Apache starts only after release preparation succeeds. The private release log distinguishes pending, unavailable and permanently closed registration.

During overlapping deployments, replacement containers serialize their release steps against the same writable MySQL server. Keep schema changes compatible with the previous version while it serves traffic. For an incompatible schema change, schedule a maintenance window, pause public traffic and stop the previous instance, take verified backups, deploy the new version, and resume traffic after readiness passes.

Register future CMS modules through `config/cms.php`. Supply a private initializer that creates the approved initial revision only when a page has no revision history.

The release registers ten individual service pages and the Telepsychiatry, Patient Information, and Office Fees & Policies pages in addition to Homepage, About, and Services Overview. Each page has its own revision history and readiness entry. The release also initializes the [Testimonials Management collection](testimonials-management.md) and includes it in readiness. It also initializes and checks the [Accepted Insurance collection](accepted-insurance-management.md). See the [Individual Service Editor](individual-service-editor.md) and the [practice page editors](practice-page-editors.md) for content ownership and verification requirements.

The release registers existing bundled images and fills missing bundled metadata for the [Media Library](media-library.md). The migration adds a file deletion journal to the existing CMS schema. Readiness checks that the journal is accessible. Keep the database and private media volume together when backing up or restoring. Owners can retry interrupted file deletions from the usage report.

The release initializes [Website Settings](website-settings.md) within the existing CMS tables and checks for a published settings revision. It imports the approved shared branding and navigation on first use. During a settings database outage, Contact, Appointments, and Patient Portal serve a limited layout with an explicit notice and continue providing independently confirmed telephone or Tebra access where available.

## Health checks and public routes

- `/live` returns HTTP 200 when Laravel can handle requests, including during a MySQL outage or maintenance mode. It needs neither a session nor a database connection.
- `/up` returns HTTP 200 when the production app can connect to MySQL, read the required schema, confirm CMS initialization, access its assets, runtime directories and private media path, and reconcile the published telephone and Tebra handoffs. It can report readiness before an Owner exists. It returns a generic HTTP 503 if a check fails or maintenance mode is active. The startup mount check establishes that the media path is backed by the persistent volume. Runtime readiness checks directory access. Verify individual uploaded files during restore and deployment smoke tests.
- Contact, Appointments and Patient Portal work without a Laravel session. During a MySQL outage, the verified telephone and Tebra links can come from separate authenticated files on the existing volume. Pending or invalid files withhold the corresponding values. Email, fax, hours, office address and directions require MySQL. Each page returns 503 if it has no confirmed way to provide its service. Keep the same application key and volume across releases. [Contact availability and recovery](contact-information.md#telephone-availability)
- Homepage, About, Services Overview, individual service pages, Telepsychiatry, Patient Information, Office Fees & Policies, and uploaded CMS media return HTTP 503 when MySQL cannot supply the required publication data. Bundled approved content can be displayed after MySQL confirms the page has no published revision. With a healthy database, an individual missing upload returns HTTP 404. The database and media volume must be backed up together.
- Admin sign-in, authenticated administration and private previews use the configured session and database. Their authentication, CSRF and rate limits remain in effect.

## Verify on Easypanel before releasing

Deploy the image to a separate Easypanel staging App with private MySQL and a persistent volume at the same path. Verify browser Owner registration with a synthetic authorization and no mail settings, secure login through the HTTPS proxy, permanent registration closure, the public pages and Tebra links, health checks, and an authenticated draft and publish cycle. Verify that the same published content, draft, administrator account and uploaded image survive another deployment. Confirm how the proxy handles an unhealthy App during a database outage. Platform routing can affect whether the application’s outage pages reach visitors.

## Backups and failed deployments

- Schedule MySQL backups through Easypanel and back up `falola-media` separately. Take coordinated backups before schema changes. Store the existing `APP_KEY` in a protected secret backup and test restoration in staging.
- Open the deployment action output for Docker build failures and the App service logs for startup failures. The last release stage helps identify a missing or read-only volume, unreachable MySQL, a lock timeout, a migration or CMS initialization failure, or an invalid Owner authorization artifact.
- After correcting the failed step, redeploy through Easypanel. Review a partially applied MySQL migration with the hosting operator before retrying. A failed deployment leaves database recovery to the operator.
- For a restore, use a coordinated database and media backup and its matching application key. Verify published pages, administrator sign-in and existing images before reopening traffic.
