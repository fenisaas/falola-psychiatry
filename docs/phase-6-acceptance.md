# Phase 6 final acceptance and handover

## Release recommendation

**Conditionally Ready.** Local Phase 6 acceptance and the browser onboarding correction were verified. Production release requires a reviewed release commit, approved first-Owner authorization, actual Docker and Easypanel staging checks, and practice confirmation of applicable public details. The current worktree includes previously completed work based on `f0fc94b526dc`. No release was pushed or deployed. [Onboarding correction and verification](initial-owner-registration.md)

## Handover index

- [Client administration guide](client-administration-guide.md)
- [Technical handover](technical-handover.md)
- [Easypanel deployment checklist and rollback procedure](phase-6-deployment-checklist.md)
- [First production Owner registration](initial-owner-registration.md)
- [Practice verification checklist](practice-verification.md)
- [Existing Easypanel architecture and configuration](easypanel-deployment.md)
- Public screenshots for [desktop](screenshots/phase-6-public-desktop.png), [tablet](screenshots/phase-6-public-tablet.png), and [mobile](screenshots/phase-6-public-mobile.png)
- Administration screenshots for the [dashboard](screenshots/phase-6-dashboard.png), [desktop editor](screenshots/phase-6-contact.png), [tablet editor](screenshots/phase-6-admin-tablet.png), [mobile editor](screenshots/phase-6-admin-mobile.png), and [Media Library](screenshots/phase-6-media.png)

The accompanying evidence includes route and workflow tables, test and audit outputs, outage and restore results, and supplemental screenshots. It uses synthetic results and omits credentials, activation messages, raw database dumps, and private volume files.

## Functional acceptance matrix

| Area | Expected behavior | Verification and result | Remaining production or practice dependency |
| --- | --- | --- | --- |
| Public routes and shared layout | Nineteen public pages work with consistent header, footer, patient navigation, images and metadata | Chromium checked all routes, internal destinations, image decoding, links, CSS layout, titles and descriptions. All returned 200. Chromium also verified representative pages at eight widths, and Firefox verified Home, Contact and Appointments at the same widths. | Confirm production HTTPS, domain, indexing policy, and approved practice data. |
| Dashboard | Accurate content counts, working actions and truthful status | Browser verified 19 public pages and the corrected insurance and media links. The test suite checks real image counts, attribution, draft and published activity, preview and configured status. The traffic cards identify the unconfigured analytics state. | Practice must confirm testimonial publication authorization and Tebra provider behavior. |
| Pages and settings | Private drafts and history, Owner publish, public change, restore as draft and republish | Chromium verified the complete lifecycle for 21 editors and collections using synthetic changes. The original public content was republished and checked after each workflow. Feature tests also cover revision integrity and permission boundaries. | Confirm authorized production editors and the change approval process. |
| Authentication and administration | Owner and Editor roles, password changes and recovery, session invalidation, optional two-factor and Owner protection | Browser verified Owner and Editor sign-in, invalid login, CSRF, Editor activation and new password, direct Owner-only route denials, mobile navigation and logout. Automated coverage exercised rate limits, profile changes, recovery, recovery codes, two-factor attempts, session revocation, last-Owner protection and attribution. The onboarding correction verified browser registration and permanent closure. | Approved first-Owner authorization, trusted proxy, secure cookie and public access rules in Easypanel. |
| Media | Search, filters, uploaded and bundled assets, history protection and recovery | Browser verified gallery and list view and editor image selection. The complete suite covers pagination and search behavior, download and validation, batch uploads, alt text, usage, replacement, protected and unused deletion, and retry after a filesystem failure. | Verify persistence through a real staging container replacement and confirm storage permissions. |
| Testimonials and insurance | Separate collections, ordering, visibility and authorization | Collection tests cover private working copies, Owner publication, order restoration and nonreactivation of withdrawn records. | Confirm usage authorization and current insurance participation. |
| Website Settings and shared contact | Published branding and factual practice details appear in existing placements | Browser and feature tests cover private changes, affected public pages and preserved independent revisions. Appointment Integration retains ownership of Tebra. Homepage retains the office photo. | Verify practice address, channels, ZIP and hours. |
| Tebra and confirmed phone | Automatic scheduler, external portal, independent recovery | Browser used a controlled scheduler response and verified automatic loading and external fallback. Automated and separate local MySQL processes verified stale and competing writes, atomic states, pre- and post-commit interruption and cold-process recovery. | Verify actual provider reachability and Easypanel routing. No real booking or portal sign-in was performed. |
| Automatic release and resilience | Explicit MySQL, guarded startup, idempotent initialization and independent health endpoints | MySQL tests exercised the release path on fresh and populated databases, both with and without Owner authorization. Two local release processes preserved both file hashes. A logical MySQL backup and coordinated private volume restored to a separate schema and matched the source after initialization. | Actual Docker and Easypanel persistence and startup, backups, and health routing. |
| SEO Management and Google Reviews Integration | Excluded | No management interface or shortcuts remain. Existing page metadata and `robots.txt` were checked. No application sitemap exists. The legacy inventory's sitemap is historical. | None for an administration module. Confirm the intended production indexing policy. |

## Corrections and security findings

| Severity | Finding | Resolution |
| --- | --- | --- |
| High | Installed versions of Laravel and Symfony components had published dependency advisories affecting validation, URL generation and mail handling, among other areas. | Updated the lockfile within the installed release lines. Laravel is 13.44.1 and affected Symfony components are 8.1.12. Composer now reports no advisories. |
| High | The optional local toolchain resolved a vulnerable `ws` version in the npm lockfile. | Updated `ws` from 8.22.1 to 8.23.1. npm now reports zero vulnerabilities in the audited tree. `ws` is a transitive optional toolchain package. |
| Medium | Unhandled production database exceptions could reach the framework logger with bound values and driver details. | Production now logs a sanitized route-level message. A synthetic regression test checked that response and log output with sensitive fixture input. |
| Medium | Already implemented settings editors were hidden from Editors, while the dashboard's insurance shortcut was inactive. | The sidebar exposes the existing Editor draft permissions. Owner-only publication and account permissions are enforced on the server. The insurance shortcut now opens the implemented module. |
| Medium | The media gallery and editor image picker requested broken thumbnails for records whose files were missing. Those records could still be selected in the picker. | The gallery shows an unavailable state. The editor blocks selection, while the library still exposes the affected metadata for diagnosis. Feature and browser checks covered the missing file and a successful selection. |
| Low | The admin sidebar, top bar, and services screen held launch placeholders and an excluded SEO entry. | Removed those controls. Existing service editing and ordering remain accessible. |

The targeted review covered authentication, role enforcement, session and password handling, two-factor and recovery, CSRF, rate limits, draft and history isolation, no-store and noindex headers, preview sandboxing, HTML escaping and link validation, media file safeguards, private storage, error reporting, and production configuration. Recovery URLs use the configured application origin. The source tree tracks `.env.example` and excludes the runtime environment file. The Apache access format excludes request paths and query strings so reset tokens are omitted. Production HTTPS, proxy, real credentials, and mail configuration were not accessed.

## Test and build results

The table records the original Phase 6 verification. The onboarding guide reports the subsequent complete suite rerun and browser checks for the correction.

| Check | Result |
| --- | --- |
| SQLite | 194 total, 191 passed, 0 failed, 3 skipped, 2,868 assertions. The skipped tests exercise the MySQL production release path. |
| MySQL 8.4.13 | 194 total, 194 passed, 0 failed, 0 skipped, 2,945 assertions. Five serial groups covered all 27 test files on a disposable MySQL database. |
| PHP and dependencies | PHP 8.5.0 local. Composer platform checks for production packages passed. Composer and npm security audits are clear for the installed lockfiles. |
| Frontend | Clean locked npm install and production bundle passed using Node 22. |
| Repository checks | Pint, route cache generation, entrypoint shell syntax, and Git diff checks passed. |
| Chromium | 1920, 1672, 1440, 1280, 1024, 768, 390, and 320px. Nineteen public content routes, five responsive public pages, four responsive editing workspaces, and 21 authenticated CMS lifecycles. The browser checked keyboard focus, independent editor scrolling and persistent actions, device switching, and immediate and delayed scheduler states. |
| Firefox | Eight widths for Homepage, Contact and Appointments. No application console or local resource errors on those pages. |
| Docker | Blocked locally. Docker, Podman, and Buildah commands and daemon sockets were absent, and creating a user namespace returned EPERM. A non-container execution of the entrypoint verified that startup stops without the required persistent mount. Docker build, actual container restart and replacement are unverified. |

All 32 public before-and-after PNG comparisons matched the approved baseline byte for byte. They cover ten pages at 1440, 768 and 390px and two mobile menu states. The administrator before-and-after capture shows the removal of nonfunctional search and notification controls. The linked handover screenshots show the regular browser viewport.

## Public route inventory

Expected HTTP 200 for each content route in this table. All pages had titles and descriptions, no broken rendered images, and shared patient navigation. The table reports existing canonical metadata. Chromium and Firefox intercepted map and scheduler traffic using a deterministic local response.

| Public route | HTTP | Main heading | Canonical |
| --- | ---: | --- | --- |
| `/` | 200 | Personalized, Evidence-Based Psychiatric Care | Absent in baseline |
| `/about` | 200 | Dr. Michael Falola, M.D., M.P.H. | Absent in baseline |
| `/services` | 200 | Comprehensive Psychiatric Services | Absent in baseline |
| `/services/adhd` | 200 | ADHD | Present and correct |
| `/services/anxiety` | 200 | Anxiety | Present and correct |
| `/services/depression` | 200 | Depression | Present and correct |
| `/services/bipolar-disorders` | 200 | Bipolar Disorders | Present and correct |
| `/services/trauma` | 200 | Trauma | Present and correct |
| `/services/ocd` | 200 | OCD | Present and correct |
| `/services/addiction` | 200 | Addiction | Present and correct |
| `/services/schizophrenia` | 200 | Schizophrenia | Present and correct |
| `/services/brief-psychotherapies` | 200 | Brief Psychotherapies | Present and correct |
| `/services/academic-coaching` | 200 | Academic Coaching | Present and correct |
| `/telepsychiatry` | 200 | Convenient Virtual Care | Present and correct |
| `/patient-information` | 200 | Helpful Information for Your Care | Present and correct |
| `/office-fees-policies` | 200 | Office Fees & Practice Policies | Present and correct |
| `/contact` | 200 | Get in Touch | Present and correct |
| `/appointments` | 200 | Schedule an Appointment | Present and correct |
| `/patient-portal` | 200 | Access the External Patient Portal | Present and correct |

The local app served `/robots.txt` with the existing empty disallow value. The Laravel application returned 404 for `/sitemap.xml` and for an unknown service. `/live` and `/up` returned 200 in healthy local verification. Production-mode readiness returned 503 under the simulated local database outage while liveness remained available.

## Administration workflow results

The full sequence passed in Chromium for Homepage, About the Practice, Services Overview, each of the ten service pages listed above, Telepsychiatry, Patient Information, Office Fees & Policies, Website Settings, Appointment Integration, Contact & Office Information, Testimonials, and Accepted Insurance. For each, the check opened existing content, saved a private draft, reviewed its preview and publication summary, published as Owner, inspected public output, opened history, restored and republished the baseline. The two collection checks included a change to the live order. Automated checks cover the remaining account, media, and malformed request cases in the matrix.

The revised initial Owner flow verifies a private, time-limited authorization, serializes account creation in MySQL, and closes permanently after success. It uses the normal sign-in form. SMTP remains optional for later email recovery. [Onboarding correction and verification](initial-owner-registration.md)

## Production release gates

1. Record the reviewed release commit and get deployment and first-Owner activation approval. Keep the current application key and take a coordinated database and private volume backup.
2. Build and run the actual Docker image in staging. Verify the MySQL release path, incomplete-startup behavior, and health probes. Restart and replace a container with the same volume, then verify accounts, revisions, media, and both handoffs.
3. Confirm the Easypanel database and volume settings, proxy and health routing, certificate and session settings, backup and restore controls, and the first-Owner registration flow through the HTTPS proxy.
4. Obtain practice approval of the facts and publication authorizations in the practice checklist. Verify the real map, scheduling link, and patient portal during authorized smoke testing.

## Backup, downtime and clinical confirmation

A MySQL logical restore and separate private-volume archive were paired using the same local key. After release preparation, source and restored SQL records matched byte for byte and the restored private-volume comparison found no differences. The only raw schema dump difference was MySQL writing an equivalent explicit character set on columns. The test preserved the account, drafts, published revisions, media files, and both signed handoffs. Production backup jobs and retention were not inspected.

During an outage, address, email, fax, hours, maps and directions are withheld. The following results were verified locally. An authorized staging check is still needed to confirm the Easypanel proxy serves the degraded pages while readiness reports 503.

| Confirmed data available | Contact | Appointments and Patient Portal |
| --- | --- | --- |
| Telephone and Tebra | 200 with confirmed telephone | 200 with confirmed access and telephone assistance |
| Telephone only | 200 with confirmed telephone | 200 with telephone assistance |
| Tebra only | 503 with a public availability notice | 200 with the corresponding confirmed destination |
| Neither | 503 with a public availability notice | 503 with a public availability notice |

CMS-dependent pages and managed public media return a styled 503 during a database outage. Administrator sessions stay database-backed in the verified production configuration. `/live` remains available and `/up` reports 503.

The approved practice ZIP is **35235**. Confirm the legacy **35173** discrepancy, office hours, fees, insurance, testimonial authorization, professional details and applicable practice policies before updating public information. Review the practice checklist and deployment gates before approving rollout.

## Phase 6 files

| Area | Added or modified files |
| --- | --- |
| Dependencies and error reporting | `composer.lock`, `package-lock.json`, `bootstrap/app.php` |
| Admin navigation and actions | `resources/views/admin/dashboard.blade.php`, `resources/views/admin/services/index.blade.php`, `resources/views/components/admin/sidebar.blade.php`, `sidebar-group.blade.php`, `topbar.blade.php` |
| Media availability | `app/Http/Controllers/Admin/CmsMediaController.php`, `app/Http/Controllers/Admin/MediaLibraryController.php`, `resources/views/admin/media/index.blade.php`, `resources/views/components/admin/media-picker.blade.php` |
| Regression coverage | `tests/Feature/AdminAccountManagementTest.php`, `AdminDashboardTest.php`, `ApplicationReadinessTest.php`, `MediaLibraryTest.php` |
| Handover | `README.md`, this report, the linked client guide, technical handover, practice checklist, Phase 6 deployment checklist, existing Easypanel guide, and eight images in `docs/screenshots/` |
