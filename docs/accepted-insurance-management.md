# Accepted Insurance Management

The insurance collection uses the existing CMS page, revision and media tables. Each provider has a stable identifier. A collection revision keeps the public names, optional logo references and alt text, visibility, order, and private verification information. Editors and Owners can save drafts. Owners publish or withdraw entries by publishing the collection.

## Imported inventory

The automatic release imports the published Homepage provider collection if it has stored entries. The established Homepage editor stores presentation settings, so the current installation imports these eight approved entries from the existing configuration, in this order.

| Order | Provider | Existing presentation |
| --- | --- | --- |
| 1 | Medicare | Existing branded text |
| 2 | United Health care | Existing inline shield mark and wordmark |
| 3 | Blue Cross Blue Shield | Existing inline symbol and wordmark |
| 4 | Aetna | Existing branded text and symbol |
| 5 | Curative | Existing branded text and symbol |
| 6 | Cigna | Existing branded text and symbol |
| 7 | ChampVa | Existing branded text |
| 8 | Viva | Existing branded text |

All eight retain their approved public presentation and start with **Awaiting practice confirmation**. The import records no verifier or historical verification date. Confirm participation, applicable networks or plans, service limitations, and any out-of-network terms with the practice. Individual eligibility and benefits still require confirmation. The mockup is a layout reference.

## Content ownership

- Accepted Insurance Management owns provider names, logos, visibility, order, participation verification, and provider history. The homepage and private preview use the same Blade section.
- The Homepage editor owns the heading, supporting paragraph, visibility, and public disclaimer. The default supporting paragraph mentions eight providers. Review it in Homepage when changing the collection count. The existing Owner publication check protects the coverage confirmation wording.
- Patient Information and Office Fees & Policies contain page-specific guidance and links. They do not render a second provider collection, and insurance publication leaves their narrative and revisions alone.
- Legacy Homepage drafts and history remain intact. The Homepage editor flags drafts containing older provider entries for practice review and transfer. Historical Homepage previews use their original entries or the published collection referenced by the revision. Restoring a Homepage revision creates a presentation draft and keeps the current public provider collection.

## Verification, media, and publication

Record current practice confirmation when adding or materially renaming a provider, or reactivating a withdrawn provider. Confirmation is tied to the exact provider and display names and records the signed-in administrator and time. Notes, supporting references, and review dates are private. The collection manages provider listings; existing policy text owns any plan-specific explanations and this module adds no new coverage or eligibility claims.

Use the shared media picker for replacement images. The pipeline accepts JPEG, PNG, and WebP with matching file types, a maximum upload size of 8 MB, dimensions from 320×180 to 6000×6000, and a maximum of 16 megapixels. PNG and WebP can retain transparency. Existing inline marks remain available for their original providers. Removing a logo leaves a text card. An uploaded logo is public only while referenced by a visible published entry or another published section. Earlier revisions keep their media references for private preview.

Publishing applies the collection’s staged changes together. Restoring an individual provider preserves current order and visibility and retains only current verification that matches the restored provider names. Restoring order is a separate draft action. An intentionally empty collection stays empty across deployments.

The existing release registers the collection and includes it in readiness. No new migration, Easypanel setting, or manual production command is required. [Deployment guide](easypanel-deployment.md)
