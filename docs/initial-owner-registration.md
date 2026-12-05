# First production Owner registration

First-Owner registration uses the existing code deployment and the private administration sign-in design. The deployment imports a one-time authorization. The designated Owner then chooses a password in the browser and signs in through the existing administrator guard. SMTP is optional for later password recovery.

## Prepare the authorized release

1. Obtain explicit approval for the intended first Owner's email address and for preparing the deployment. Confirm the recipient's identity and where to deliver the setup token privately.
2. From the project directory **on your local machine**, choose a new private file outside every Git checkout. Run the following with the approved email in place of the example. Keep this directory access restricted.

   ```bash
   mkdir -p -m 700 "$HOME/.falola-private"
   APP_ENV=local php artisan admin:prepare-registration --no-interaction \
     --email='approved-owner@example.test' \
     --token-file="$HOME/.falola-private/owner-setup-token"
   ```

3. The command creates `config/initial-owner-authorization.json` with the approved email and the SHA-256 verification hash. The separate file contains the 64-character token and has owner-only permissions. The command prints no token. Review the release diff and include only the hash-only authorization artifact with the application changes. Keep the token file out of Git, build contexts, screenshots and support logs.
4. Deliver that revision through the existing approved code deployment workflow. The startup process applies migrations, initializes missing CMS content, reconciles the telephone and Tebra handoffs, and imports the authorization. The first successful import starts its **24-hour** validity period. A redeploy of the same authorization keeps the original activation and expiration times.

## Create the Owner in the browser

1. Open the practice's canonical HTTPS site and add `/admin/register`. Open it directly so the token never appears in a link or query string.
2. Paste the token into **Setup token** and select **Verify setup token**. The browser then has **10 minutes** to complete the account form, within the original 24-hour authorization window.
3. Enter **Full name**, check the read-only **Authorized email address**, and enter and confirm a strong password of at least 15 characters. Choose **Create administrator account**.
4. On the sign-in screen, sign in using the authorized email and the new password. Set up two-factor authentication under **Profile** and store the recovery codes privately.
5. In a signed-out or private browser window, check that `/admin/register` returns 404. Remove the temporary hash-only artifact from the next release and remove the plaintext token from private storage when it is no longer needed.

If the browser session expires while the deployment token is still valid, verify the same token again. If the token expires before registration, replace the old artifact using a fresh token file and a newly approved deployment. The new release revokes the previous authorization and its outstanding browser sessions. To revoke without replacement, deploy with the artifact removed. Redeploying an expired or revoked artifact leaves it unusable.

## Startup, security and recovery

- The token has 256 bits of randomness and travels only in a CSRF-protected POST. Verification compares its hash in constant time. Each sending endpoint shares a limit of five submissions per minute per IP and thirty per minute overall.
- Verification rotates the browser session and stores only the authorization row ID and its deadline in the server-side session. The final submission rechecks both deadlines, the current authorization, and Owner eligibility under the existing MySQL account lock. The submitted form cannot select a role or substitute an email address. The account, activity entry, durable establishment timestamp, and token consumption commit together.
- The establishment timestamp lives independently of account records. Upgrades mark installations with existing administrators or historical creation activity. Subsequent changes to, or accidental loss of, an Owner account leave registration closed. The existing authorized Admin Users flow handles later administrators.
- `/live` retains its process-liveness behavior. `/up` checks production configuration, MySQL and schema, CMS initialization, assets, persistent storage, and both durable handoffs. A healthy installation can serve the public website while the first Owner registers, while an authorization is absent, or after it expires. The secure registration route responds with 404 when closed. The private release log reports the onboarding state without the email, hash or token. Ordinary admin routes require sign-in.
- The app requires the existing MySQL connection, stable application key, private volume, compiled assets, HTTPS and a working server-side session store. Production uses database-backed sessions by default and switches to them automatically if hosting supplies a cookie or array driver. Existing cookie-backed sign-ins may require signing in again after deployment. SMTP settings and first-Owner environment variables are unnecessary for this workflow.
- Preserve the establishment timestamp and authorization history in MySQL backups. After an Owner has been established, restore a corresponding backup before admitting traffic. If recovery requires a backup from before establishment, keep registration artifacts out of the recovery release, hold traffic through release initialization, and coordinate secure recovery with the infrastructure administrator. Password or two-factor recovery follows the normal account recovery procedure.

## Visual and technical review

| Width | Verify setup token | Create administrator account |
| --- | --- | --- |
| 1440px | [Desktop verification](screenshots/owner-registration-verify-desktop.png) | [Desktop account creation](screenshots/owner-registration-create-desktop.png) |
| 768px | [Tablet verification](screenshots/owner-registration-verify-tablet.png) | [Tablet account creation](screenshots/owner-registration-create-tablet.png) |
| 390px | [Mobile verification](screenshots/owner-registration-verify-mobile.png) | [Mobile account creation](screenshots/owner-registration-create-mobile.png) |

Chromium ran both steps at each width with synthetic accounts. Browser checks verified CSRF enforcement, token masking and invalid-token feedback, rejection of replayed session cookies, a fixed authorized email, sign-in and closure in a new browser session. Native MySQL used two separate worker processes and the real database row lock. Both submissions waited for the lock, then one created the Owner and the other was rejected. One audit event and one consumed authorization persisted.

| Check | Local result |
| --- | --- |
| SQLite | 203 passed, 5 MySQL-only tests skipped, 0 failed. |
| MySQL 8.4.13 | 208 passed, 0 skipped or failed. The run covered all 28 test files. |
| Public visual regression | All 32 comparisons matched the approved Phase 6 captures byte for byte. |
| Build and repository checks | Vite production build, Pint, route cache, container entrypoint syntax and Git diff checks passed. |

Docker, Podman, and Buildah were unavailable locally. No daemon socket was present and user-namespace creation was denied. The actual production image and observed behavior through the Easypanel HTTPS proxy still need an authorized staging check. The [Easypanel deployment checklist](phase-6-deployment-checklist.md) records the outstanding hosting checks.

## Changed files

| Area | Files |
| --- | --- |
| Authorization | Added `app/Support/InitialOwnerRegistration.php`, `app/Console/Commands/PrepareInitialOwnerRegistration.php`, and `database/migrations/2026_12_05_092306_add_initial_owner_registration.php`. Updated `config/production.php`. |
| Registration UI | Added `app/Http/Controllers/Admin/InitialOwnerRegistrationController.php` and `resources/views/admin/auth/register.blade.php`. Updated `routes/admin.php`, `app/Providers/AppServiceProvider.php`, and `bootstrap/app.php`. |
| Startup and accounts | Updated `app/Console/Commands/PrepareProductionRelease.php`, `app/Console/Commands/CreateAdministratorOwner.php`, `app/Support/AdministratorAccounts.php`, and `app/Support/ProductionReadiness.php`. Removed `app/Support/ProvisionProductionOwner.php`. |
| Verification | Added `tests/Feature/InitialOwnerRegistrationTest.php`. Updated `tests/Feature/ProductionReleaseTest.php` and `tests/Feature/MysqlReleaseTest.php`. |
| Handover | Added this guide and six screenshots. Updated `README.md`, `docs/easypanel-deployment.md`, `docs/phase-6-deployment-checklist.md`, `docs/phase-6-acceptance.md`, `docs/technical-handover.md`, and `docs/client-administration-guide.md`. |
