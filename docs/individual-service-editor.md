# Individual Service Editor

The editor uses the same revision, permission, private media and preview infrastructure as the Homepage, About page and Services Overview. Each existing public slug maps to a separate CMS page identified by `service-<slug>`. Saving, publishing and restoring revisions affect the selected service. Draft previews use the signed-in administrator’s session and the selected service.

## Shared information

- The published individual service revision supplies the service title and any replacement listing thumbnail to the Homepage and Services Overview. The thumbnail’s alt text travels with a replacement. The separately editable hero image and crop apply to the individual page.
- Services Overview owns listing order, card summaries and alt text for the original bundled thumbnails. Publishing an Overview revision changes those fields without publishing individual service drafts. Thumbnail replacements continue to use their own descriptive alt text.
- A restored service revision is a new draft. Publishing it can restore its title and thumbnail across the shared surfaces. Overview history records Overview changes, and individual service history records title and replacement thumbnail changes from the corresponding editor.
- The editor keeps existing public URLs and appointment destinations. Text is stored as plain text and rendered escaped. Educational links use the URLs already approved for the service. The existing page layout defines which sections can be edited.

## Editable sections

Every service has editable hero information, overview, common concerns, evaluation and care, when to seek help, appointment card, educational information and closing call to action. The Media & Images tab edits the hero and shared listing thumbnail. SEO & Settings edits the page title and meta description and shows the canonical URL.

| Service | Service-specific content |
| --- | --- |
| ADHD | Existing overview, concerns, evaluation and one educational source |
| Anxiety | Existing overview, concerns, evaluation and one educational source |
| Depression | Existing overview, concerns, evaluation, urgent support note and one educational source |
| Bipolar Disorders | Existing overview, concerns, evaluation and one educational source |
| Trauma | Existing overview, concerns, evaluation and one educational source |
| OCD | Existing overview, concerns, evaluation and one educational source |
| Addiction | Existing overview, concerns, evaluation, urgent support note and two educational sources |
| Schizophrenia | Existing overview, concerns, evaluation, urgent support note and one educational source |
| Brief Psychotherapies | Existing overview, concerns, suitability and care, and one educational source |
| Academic Coaching | Existing overview, concerns, scope of support and one educational source |

## Initialization

The automatic release registers all ten services through the CMS registry, imports the approved content and photographs when revision history is missing, and preserves existing history. The readiness endpoint uses the same registry. There are no new migrations or production commands. A development-only initialization command accepts an existing service slug and invokes the same importer. [Easypanel deployment guide](easypanel-deployment.md)
