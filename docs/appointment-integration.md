# Appointment Integration

Appointment Integration owns the public Tebra scheduling destination, patient portal destination, scheduler presentation, delayed-loading notice, and optional external scheduling destination. The initial release imports the approved deployment settings. An empty external fallback follows the scheduling URL. Existing appointment buttons keep using the internal Appointments page. Website Settings and page editors retain their existing labels.

The default public scheduler loads automatically inside the existing responsive iframe and continues to offer an external scheduler link and the practice telephone number. External-only mode preserves the same handoff page and fallback. The Patient Portal uses a browser link to Tebra. Private previews render the same page components and use a local placeholder for the scheduler to avoid third-party traffic while editing.

## Destination policy and verification

New settings must use HTTPS on the currently approved scheduler and portal hosts. Scheduling and fallback accept the existing scheduler path and a single practice key parameter. The portal accepts its approved login path. Credentials, fragments, nonstandard ports and redirect parameters are rejected. A different Tebra host or link pattern needs deployment-level review before the allowlist changes. Tebra controls any redirects that occur in the user’s browser.

The configuration check validates the saved destinations locally. The browser check lets an authorized administrator open the saved links and record a successful, unsuccessful, or inconclusive outcome. It records the administrator, time, and exact revision fingerprint. Edits and restores require their own verification. Laravel makes no outbound verification requests. These checks provide no assurance about availability, account access, booking, or the results of following a redirect. The module handles no patient records, credentials, or scheduling submissions.

## Publication and recovery

Owners and Editors can create drafts, verify saved configuration, preview revisions and restore earlier values as drafts. Only an Owner can confirm and publish a change. Publication applies one Tebra revision and leaves Website Settings and other CMS drafts alone.

MySQL is authoritative after initialization. The release imports the approved deployment settings once and confirms the published revision on the existing private Easypanel volume. Later changes to deployment defaults do not override a published configuration. The volume copy contains Tebra settings only. It uses the stable application key to authenticate the payload.

Publication locks the Tebra file on the shared app volume and serializes the revision with the CMS database transaction. It durably replaces the fallback with a pending marker before MySQL can commit. A failed pending write prevents publication. After commit, it atomically replaces the marker with the signed confirmed revision. A failure after commit leaves the handoff pending. Healthy requests, readiness checks and startup reconcile it from MySQL, including after an interrupted or rolled-back publication. The handoff serves confirmed revisions only.

During a MySQL outage, Appointments and Patient Portal can use the current authenticated file. A missing, unreadable, pending or unauthenticated Tebra file leaves the pages available with a confirmed telephone and a patient-facing notice. The telephone uses its own independently reconciled file. A page with neither a confirmed destination nor a confirmed telephone returns 503. Application readiness still depends on MySQL and both confirmed handoffs. Liveness is independent. Tebra provider availability itself is excluded from readiness checks. [Contact availability](contact-information.md#telephone-availability)

The existing persistent private volume and stable application key must follow container replacements. The volume lock assumes one app service or processes sharing that same volume. Restore MySQL and the volume from a consistent backup and let release preparation reconcile them before serving traffic. No additional services, volume, or manual production command is needed. [Easypanel deployment guide](easypanel-deployment.md)
