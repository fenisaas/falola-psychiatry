# Testimonials Management

The collection uses the existing CMS page, revision, and activity tables. Each entry has a stable identifier. A collection revision records quotes, attribution, optional supplied ratings and sources, visibility, order, and internal authorization confirmations. No database migration is required.

## Content ownership and import

The Homepage editor controls the carousel heading, section visibility, autoplay, and interval. Testimonials Management owns the individual entries and their order. The Homepage editor links to the collection. Both the homepage and the private preview use the same Blade carousel.

The automatic release imports entries from the current published Homepage revision when it contains them. The established Homepage editor stores presentation settings and ordinarily displays the eleven approved bundled entries. Those entries are therefore the import source for installations with that structure. The import preserves their wording, attribution, display dates, and order. It records neither ratings nor authorization when none was supplied. An initialized collection is preserved on later deployments, including withdrawn entries and intentionally empty public results.

Legacy Homepage drafts and revisions are retained. If a draft contains older entries, the Homepage editor points the administrator to its preserved history and the new collection. Review and transfer approved changes through Testimonials Management; the import does not publish legacy drafts. New Homepage revisions reference their associated published collection for private historical preview. Older revisions use their stored entries or the bundled collection that accompanied them. Restoring a Homepage revision changes the page’s presentation draft. The live collection remains managed in Testimonials Management.

## Authorization and revisions

Editors and Owners can create and save collection drafts. Only Owners can publish and withdraw entries. The publication confirmation covers all changes in the collection, including saved drafts, visibility, and order. Ordering can be staged by dragging an entry or using Move up and Move down.

The practice must verify authorization for the eleven existing published entries. The module records confirmation for a specific quote, display attribution, supplied rating, and source, along with the approving administrator and confirmation time. A new or materially edited entry requires a current confirmation before publication. Publishing unchanged existing entries does not manufacture an authorization record. Supporting documentation should stay in the practice’s approved system. A CMS confirmation does not replace appropriate authorization.

Revision history is private. Restoring an individual entry preserves other entries, the current display order, and its current visibility. Replacing material through restoration clears that entry’s previous confirmation. Restoring an old display order is a separate draft action. Public data includes only visible entries and their public attribution. Draft content, withdrawn entries, and authorization records stay out of public responses.

The release initializes and checks the collection automatically. MySQL outages use the established homepage HTTP 503 response. [Easypanel deployment guide](easypanel-deployment.md)
