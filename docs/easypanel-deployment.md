# Falola Psychiatry Practice on Easypanel

**Routine release** — Push the code to the configured repository branch, select **Deploy** in Easypanel, then check the deployment output and open the website and admin sign-in page.

## One-time Easypanel setup

1. Use an **App** service for the existing website with **GitHub** or **Git** as its source. Set the build path to the repository root. Select the **Dockerfile** builder with `Dockerfile` as its file. Leave the start command at the image default so the release entrypoint runs. The build installs production PHP dependencies and compiles the public and admin assets and fonts.
2. Keep the existing **MySQL** service and database. Use the **internal** host and port from its Credentials tab. Use the application database user with permissions for pending migrations and application reads and writes. Keep MySQL private. MySQL 8.4 with InnoDB is the tested baseline.
3. Add an App **Volume** named `falola-media` mounted at **`/var/www/html/storage/app/private`**. Reuse this volume on replacements and rebuilds. The image checks the exact mount and verifies access as `www-data` before serving the website. Leave source code, `public/`, `public/build/`, and `bootstrap/cache/` in the image. Runtime caches and compiled Blade views can be regenerated.
4. Attach the production domain and enable HTTPS. Set its destination to internal **HTTP on port 80**. Use the image health check on **`/up`** and allow its startup grace period when configuring platform health checks. Keep one App replica on a server with a local media volume. A future multi-node deployment needs storage accessible to every replica.

[Easypanel App service](https://easypanel.io/docs/services/app) · [Easypanel MySQL service](https://easypanel.io/docs/services/mysql)

If an existing container holds uploads outside the named volume, arrange a provider-assisted copy of the private directory before replacing the container. Preserve the database and relative file paths. If the old deployment mounted all of `storage/`, copy its `app/private/` contents into the new mount and verify that existing photos load before retiring the old volume.

### Environment variables

Enter these in the App service **Environment** panel. Use existing production values for the application key, database credentials and integrations.

| Setting | Value |
| --- | --- |
| `APP_ENV`, `APP_DEBUG`, `SESSION_SECURE_COOKIE` | `production`, `false`, `true` |
| `APP_URL`, `APP_KEY` | The site's canonical HTTPS URL and existing Laravel encryption key. For a new installation, use a securely generated Laravel `base64:` key. Preserve the key in the secret store and backup. |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | `mysql` and the existing MySQL service values. Use the internal host and port, normally `3306`. When supplying these individual variables, leave `DB_URL` unset. |
| `SESSION_DRIVER`, `CACHE_STORE` | Recommended `database` for both so overlapping deployments share sessions and rate limits. |
| `CMS_MEDIA_DISK` | `local`. Keep Laravel's default storage path, `/var/www/html/storage`. |
| `ADMIN_PASSWORD_RESET_ENABLED`, `MAIL_MAILER` | `true`, `smtp` |
| `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | Working SMTP credentials and a verified sender. Set `MAIL_SCHEME` if your mail provider requires a specific scheme. |
| `PRODUCTION_OWNER_BOOTSTRAP`, `PRODUCTION_OWNER_NAME`, `PRODUCTION_OWNER_EMAIL` | Set the flag to `true` and supply the authorized Owner's name and mailbox for first-time provisioning. Disable the flag and remove the name and email once activation is complete. Existing active Owners are preserved. |

Preserve existing `TEBRA_` settings. Keep secrets in the panel and out of repository files and log excerpts.

### First Owner

Before first deployment, confirm the SMTP account and sender are active and that you can access the authorized Owner mailbox. The release creates the account only on explicit activation and checks that SMTP accepts the password setup email. Open the email, set the password, sign in, and enroll in two-factor authentication. Store the recovery codes securely. If the setup link expires, use **Forgot password** at admin sign-in. The password reset page consumes the token after the password is set.

If SMTP fails, startup reports the failed stage and rolls back the first-Owner account transaction. Correct the mail settings and redeploy. If SMTP is unavailable for the environment, arrange verified provider-assisted onboarding using a private deployment action and an expiring, single-use credential delivered through an authenticated secret channel. This alternative requires separate implementation and verification. Use the same verified escalation for account recovery when both email recovery and two-factor recovery codes are unavailable.

## What runs automatically on each deployment

1. The entrypoint verifies the media mount, runtime permissions, PHP configuration and built assets.
2. It waits for MySQL with bounded retries, acquires a named lock scoped to the database, and applies pending forward migrations.
3. It initializes missing CMS modules from the registry. Existing published revisions, drafts, revision history, users, settings and media are preserved.
4. It verifies Owner access and database readiness. Apache starts only after these checks succeed. The runtime health check continues to check database connectivity.

During overlapping deployments, replacement containers serialize their release steps against the same writable MySQL server. Keep schema changes compatible with the previous version while it serves traffic. For an incompatible schema change, schedule a maintenance window, pause public traffic and stop the previous instance, take verified backups, deploy the new version, and resume traffic after readiness passes.

Register future CMS modules through `config/cms.php`. Supply a private initializer that creates the approved initial revision only when a page has no revision history.

## Backups and failed deployments

- Schedule MySQL backups through Easypanel and back up `falola-media` separately. Take coordinated backups before schema changes. Store the existing `APP_KEY` in a protected secret backup and test restoration in staging.
- Open the deployment action output for Docker build failures and the App service logs for startup failures. The last release stage helps identify a missing or read-only volume, unreachable MySQL, a lock timeout, a migration or CMS initialization failure, or first-Owner and SMTP setup problems.
- After correcting the failed step, redeploy through Easypanel. Review a partially applied MySQL migration with the hosting operator before retrying. A failed deployment leaves database recovery to the operator.
- For a restore, use a coordinated database and media backup and its matching application key. Verify published pages, administrator sign-in and existing images before reopening traffic.
