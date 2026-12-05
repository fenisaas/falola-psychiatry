# Website Settings

Website Settings owns the shared public practice display name, header and footer branding, navigation presentation, footer wording, social profile links, and sticky header preference. The first deployment imports the approved site values. Owners and Editors can save drafts. Owners can publish a complete settings revision after reviewing the affected sections. The revision history records the author and changed sections. Restoring history creates a draft and revalidates external links and media.

| Section | Supported settings |
| --- | --- |
| General | Practice display name for accessible branding and copyright |
| Branding | Header logo, footer logo, logo alternative text, and an optional square PNG favicon |
| Header & Navigation | Labels, order and visibility of six existing links, and the two patient-access button labels |
| Footer | Practice description, quick links heading and labels, link order, and copyright wording with the current year |
| Social Media | Optional HTTPS profiles on Facebook, Instagram, LinkedIn, X, and YouTube, with labels, visibility and order |
| Website Preferences | Keep the header visible while scrolling |

The existing Services header link continues to open Services Overview. The ten individual service routes and their order remain owned by Services Management. The available footer destinations include the existing Office Fees & Policies page. The practice had no approved social profiles to import. Empty or hidden profiles render no links.

Page editors continue to own page copy, medical content and hero headings. [Appointment Integration](appointment-integration.md) owns the Tebra destinations and scheduler behaviour. Shared practice contact values come from the published Contact & Office Information revision. Canonical domain and page metadata stay with their existing sources. [Contact information ownership](contact-information.md) The mockup's tagline, general description, location editor, public/private switch, and theme controls have no settings in this release. Hosting controls and credentials remain in Easypanel.

## Media and previews

Use the Media Library picker to select or upload branding. The bundled header and footer logo remains the initial asset, and browsers continue using the existing bundled favicon until an Owner publishes a square PNG. Desktop, tablet, and mobile previews render the approved homepage and shared Blade components. The mobile header preview opens the actual menu for inspection. Draft links and uploaded images are available only through authenticated previews.

Replacing an image saves a reference and leaves the original bytes intact. Published, draft, and archived branding references appear in the Media Library and protect their files from deletion. If a published logo file is missing, the site shows the current practice name in that placement. Existing logo alternatives can be edited independently of the asset default.

## Release and availability

The automatic release initializes the Website Settings CMS page if it lacks history. It uses the existing database schema and preserves existing revisions, accounts, drafts, and media. Readiness requires a published settings revision. The application reads settings once at the public route boundary and passes the presentation into the shared layout. The layout uses the approved bundled values when a healthy application can establish that no settings page was initialized.

If MySQL is unavailable or an initialized Settings page has no current published revision, CMS pages return a controlled 503. Contact, Appointments, and Patient Portal show an explicit reduced-navigation notice, retain their independent contact and patient-access paths, and omit configurable clinic branding and social links until settings recover. Their sessions remain stateless. The durable handoff applies exclusively to Tebra settings. Production rollout still requires the existing MySQL, persistent storage, and first-Owner SMTP prerequisites. [Easypanel deployment guide](easypanel-deployment.md)
