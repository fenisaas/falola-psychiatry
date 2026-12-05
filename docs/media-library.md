# Media Library

Owners and Editors can browse, upload, download, and manage default alternative text in **Website Content → Media Library**. The library and the existing page editor pickers use the same CMS media records and private storage. The approved site bundles 41 raster images across Homepage, About, Services, Telepsychiatry, Patient Information, Office Fees & Policies, and Contact. Uploads appear in the same catalogue with their actual metadata. The default favicon and inline insurance marks are maintained with the website code. Owners can publish a square PNG favicon from [Website Settings](website-settings.md).

## Uploads and replacement

The library processes up to ten selected images one at a time. An unsuccessful image can be retried separately, and successful images are immediately available to CMS selectors. The existing upload pipeline accepts JPEG, PNG, and WebP up to 8 MB. It verifies content and dimensions, decodes and re-encodes images to strip metadata, and stores the result under a generated name on the private media volume. Thumbnails are downsampled for the authenticated gallery. Public and private media delivery retain their existing URLs and access checks.

Replace uploads a separate asset. Follow a usage link to the CMS editor, select the new asset, and save a draft. Public changes take effect when an Owner publishes. The original file and historical references remain available.

Default alternative text is applied when selecting an image for a new placement. Each CMS revision still owns its placement-specific text, including deliberately decorative images. Change existing placement text in its page editor.

## Usage and deletion

The report reads revision media relationships and supported image fields, including older embedded references. It distinguishes current public placements, current drafts, historical revisions, and protected placements such as hidden images. Shared service thumbnails and the known Contact and branding references are included. The report links to the relevant asset, editor or historical preview. It measures available files and lists unavailable records separately. Bundled files remain protected even if they have no known placement.

Owners can confirm deletion of an unused upload. The library checks the asset row and its references in a transaction. The revision writer locks referenced assets before attachment and the foreign key restricts deletion while a relationship exists. Missing files and previously referenced files retained in revision history stay protected.

An eligible deletion records a cleanup entry and removes the catalogue record in a single transaction. The private file is removed after that commit. If storage is unavailable or the request stops, an Owner can retry the pending file deletion in the usage report. A retry also handles a file already removed before the cleanup was recorded. The report does not expose private storage paths.

## Deployment

The existing Easypanel release applies the additive deletion journal migration and registers bundled images idempotently. It fills missing bundled filenames, dimensions, and sizes without changing existing IDs, default alt text, revisions or uploaded bytes. Incomplete historical upload metadata is shown as unknown. No manual production command or storage change is required. [Easypanel deployment guide](easypanel-deployment.md)
