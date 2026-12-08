# Custom WordPress

A custom WordPress application with owned code under `wp-content`. WordPress
core, databases, generated uploads, secrets, and dependencies stay outside Git.

## Local development

Requirements:

- Docker Desktop
- Git
- Node.js 22.12 or newer

Start WordPress:

```bash
cp .env.example .env
docker compose up -d
```

Initialize WordPress, activate the custom theme and the separate AI plugin:

```bash
set -a
source .env
set +a

docker compose --profile tools run --rm wpcli core install \
  --url="$WORDPRESS_LOCAL_URL" \
  --title="$WORDPRESS_LOCAL_TITLE" \
  --admin_user="$WORDPRESS_LOCAL_ADMIN_USER" \
  --admin_password="$WORDPRESS_LOCAL_ADMIN_PASSWORD" \
  --admin_email="$WORDPRESS_LOCAL_ADMIN_EMAIL" \
  --skip-email

docker compose --profile tools run --rm wpcli theme activate custom-theme
docker compose --profile tools run --rm wpcli plugin activate katalyst-ai
```

Open <http://localhost:8080>. Local-only administrator details are stored in
the ignored `.env` file.

### Theme-owned business features

`functions.php` loads `inc/features.php`, which initializes these modules:

- `inc/services/`: service entries and capabilities;
- `inc/projects/`: portfolio entries and categories/tags;
- `inc/enquiries/`: enquiries, notifications, private clients and PDF access;
- `inc/cloudflare/`: Worker-backed document storage and activity logging.

Katalyst AI stays in `wp-content/plugins/katalyst-ai/`. The admin/login branding
stays in the existing `wp-content/mu-plugins/` component. Theme initialization
replaces the retired plugins' activation hooks; saved business data is not copied
or reset.

### Theme development

Install the frontend dependencies once:

```bash
cd wp-content/themes/custom-theme
npm ci
```

Run Vite in a second terminal while Docker remains active:

```bash
npm run dev
```

WordPress loads Tailwind CSS and JavaScript modules from
<http://localhost:5173> in the local environment, with Vite hot module
replacement enabled.

Seed the local agency pages, homepage and primary navigation with:

```bash
docker compose --profile tools run --rm -T wpcli \
  eval-file scripts/seed-local-content.php
```

The seed command intentionally refuses to run outside the local WordPress
environment. It creates missing pages and preserves existing page content.

**Home, About, Services, Works and Contact are edited directly in Gutenberg.**
Open **Pages**, select a page, change its headings, text, images or links, and
click **Save**. Named sections appear in List View and use content-only layout
locks so routine changes preserve the design. Select an image to replace it.
The theme supplies the same visual system in the editor and on the public page.
Named PHP page templates preserve the rendering if a page's slug changes.

Services, project cards and recent insights remain live collections: manage
their entries through **Services**, **Projects** and **Posts**. Their editor
previews include a **Manage content** link. The Contact introduction, next-step
message and public contact details are editable blocks; the form fields,
validation, Turnstile protection and email handling remain in the theme's enquiry
module. Form previews cannot submit enquiries from the editor.

Homepage artwork is initialized from the current project images, then belongs
to the page so managers can replace it independently. Shared default sections
such as offers and support plans are copied, not synced: editing one page does
not unexpectedly change another. The site-wide header and footer remain shared
theme components outside the page editors.

The one-time migration stores the existing design as native blocks, retaining
any supplementary page content in its original position. Subsequent requests
and local seed runs preserve saved edits, including intentionally empty pages.
Production converts its own content when the code is deployed; local database
content and test edits are not copied to production. File rollback does not
undo content migrations; retain page-content backups/revisions for recovery.

Run the local page content regression checks with:

```bash
docker compose --profile tools run --rm -T wpcli eval-file scripts/test-page-content.php
```

The **Services** administration menu manages individual service pages with the
Gutenberg editor. The existing `/services/` page remains the overview, while
published service details use `/services/service-name/`.

Seed the seven initial services used by the dynamic Services overview with:

```bash
docker compose --profile tools run --rm -T wpcli \
  eval-file scripts/seed-local-services.php
```

Seed the six initial portfolio projects and their filter categories with:

```bash
docker compose --profile tools run --rm -T wpcli \
  eval-file scripts/seed-local-projects.php
```

The public theme translates the visual and interaction system from
`katalyst.tech` into owned WordPress templates: a full-screen accessible menu,
fully global light and dark themes, editorial homepage sections, dynamic
services, filterable portfolio projects, insight cards, the secure enquiry flow,
and the existing interactive project CTA. Katalyst-hosted reference imagery is
bundled and optimized locally; the third-party template video used by the
reference site is not copied or hotlinked.

The public messaging is organized around a commercial strategy rather than a
generic list of technical skills:

- three outcome offers: launch, modernise, and automate/improve;
- globally ready remote delivery positioning;
- inspectable delivery commitments instead of invented client metrics;
- a responsible-AI statement covering human accountability, data use, and
  maintainability;
- recurring Care, Growth, and Product Partner support paths;
- enquiry and project-planner choices aligned to those outcomes.

Portfolio entries are labelled as projects rather than automatically presented
as case studies. Measurable client outcomes should be added only when Katalyst
has evidence and permission to publish them.

### Sync production content locally

Refresh the local site with published public content from production:

```bash
scripts/sync-production-content.sh
```

The command exports production content over the existing SSH connection,
validates the bundle against local WordPress, and asks before changing local
data. It upserts published posts, pages, services, referenced media, public
portfolio projects, referenced media, public taxonomy terms, navigation menus,
and the homepage/posts-page assignments. Production URLs are replaced with the
local URL.

The sync is deliberately one-way and does not copy users, enquiries, secrets,
drafts, private or password-protected content, arbitrary options, or arbitrary
post metadata. Local-only content is retained. Matching local public content
and synchronized menus can be updated, so run a validation-only pass first when
needed:

```bash
scripts/sync-production-content.sh --dry-run
```

Use `--yes` for a non-interactive confirmed sync. The production URL, SSH
target, SSH key path, and WordPress root can be overridden with the environment
variables shown by `scripts/sync-production-content.sh --help`; the private key
itself remains outside the repository.

### Cloudflare AI writing assistant

The `katalyst-ai` plugin adds a private **Katalyst AI** sidebar to the Gutenberg
editor. An authorized editor can ask for an outline, a complete draft, or an
improved version of the current draft. Generated content is previewed first and
is never saved or published automatically.

The WordPress plugin does not call a model directly. It sends authenticated
server-to-server requests to `cloudflare/katalyst-ai-worker`, which uses a
Workers AI binding. The shared token remains on the WordPress server and in a
Cloudflare Worker secret; it is never sent to the browser.

Deploy the Worker:

```bash
cd cloudflare/katalyst-ai-worker
npm ci
npx wrangler login
npx wrangler secret put WORDPRESS_SHARED_SECRET
npm run deploy
```

Use one random secret of at least 32 characters for both
`WORDPRESS_SHARED_SECRET` and the WordPress configuration. Do not commit it.
The default model is `@cf/meta/llama-3.3-70b-instruct-fp8-fast` and can be
changed in `wrangler.jsonc`.

For Docker, add the deployed Worker base URL and the same secret to the ignored
`.env` file:

```dotenv
KATALYST_AI_WORKER_URL=https://katalyst-ai.kats-com-ng.workers.dev
KATALYST_AI_WORKER_TOKEN=<same-random-secret>
```

Then recreate the WordPress container and activate the plugin:

```bash
docker compose up -d --force-recreate wordpress
docker compose --profile tools run --rm wpcli plugin activate katalyst-ai
```

Production uses equivalent server-side constants in `wp-config.php`:

```php
define( 'KATALYST_AI_WORKER_URL', 'https://katalyst-ai.kats-com-ng.workers.dev' );
define( 'KATALYST_AI_WORKER_TOKEN', '<same-random-secret>' );
```

Unpublished titles, instructions, and draft text are sent to Cloudflare when an
editor explicitly generates a suggestion. WordPress applies a strict HTML
allow-list before showing the response.

#### Public project planner

The same plugin provides `[katalyst_project_planner]` for a dedicated
`/project-planner/` page. The local content seed creates that page and adds it
to the primary navigation. Visitors move through five focused steps covering
the project type, challenge, audience, desired outcomes, current setup,
requirements, budget, timeline, and constraints.

Generation follows a separate public security path:

1. WordPress validates every answer and a single-use Turnstile token.
2. A privacy-preserving connection limit allows three briefs per hour and
   serializes concurrent requests.
3. WordPress forwards labelled project data to the authenticated `/v1/plan`
   Worker route; the Worker secret remains server-side.
4. Workers AI returns a JSON-schema brief that WordPress validates again and
   the browser renders only as text.
5. The visitor reviews the result before the existing enquiry form is
   pre-filled. Contact details are collected afterward and are not sent to the
   model.

Planning answers are not stored in WordPress unless the visitor explicitly
submits the final enquiry. The resulting brief remains editable, and the
existing enquiry consent, Turnstile, deduplication, private storage, export,
and erasure behaviour is reused rather than duplicated.

### Enquiry email delivery

The theme's `inc/enquiries/` module stores every submission before attempting an
email notification. Post SMTP is the separately installed transport and log
viewer; it is intentionally not vendored into this repository.

Install it locally with:

```bash
docker compose --profile tools run --rm wpcli plugin install post-smtp --activate
```

Configure Mailtrap Email Sandbox under **Post SMTP**, send its test email, then
open **Enquiries → Email settings** to choose the recipient and enable enquiry
notifications. Keep notifications disabled until the Post SMTP test succeeds.
The visitor address is used only as `Reply-To`; the authenticated sender must be
the mailbox or domain configured in the mail provider.

Production can later switch the Post SMTP transport from Mailtrap Sandbox to
Mailtrap Email Sending or Hostinger SMTP without changing the enquiry form.

### Private client project pages

The theme's enquiry module also provides a minimum client area without
accounts. It creates a private **Clients** administration menu and a public
`/client/` access page for project updates and PDF delivery.

To prepare a client project page:

1. Add a client in WordPress and enter the contact details.
2. Upload one PDF, choose the project status and target date, write the current
   update, and enter one milestone per line. Prefix completed milestones with
   `[x]` and incomplete milestones with `[ ]`.
3. Publish the client project so it is eligible for access.
4. Generate an access code from the client details panel and copy it when
   WordPress displays it.
5. Send the client the `/client/` URL and code separately.

Codes are random, revocable, rate-limited on the public form, and stored only as
one-way fingerprints. A generated code is shown once; resetting it immediately
invalidates the previous code. PDFs are validated, capped at 15 MB or the
server's lower upload limit, stored privately (in Cloudflare R2 when
the Worker is configured, otherwise a private database table) rather
than the public Media Library, and served through short-lived signed preview and
download links. The first version is deliberately read-only and does not
include accounts, approvals, invoices, or messaging.

### Cloudflare D1 and R2 storage

The theme's `inc/cloudflare/` module moves simple storage jobs to Cloudflare
through the same authenticated `katalyst-ai` Worker, reusing
`KATALYST_AI_WORKER_URL` and `KATALYST_AI_WORKER_TOKEN`. WordPress never holds
Cloudflare API credentials.

| Data | Where it lives |
| --- | --- |
| Client project PDFs | R2 bucket `katalyst-media` under `client-documents/<site>/<client-id>/` |
| PDF records (name, size, SHA-256, dates) | D1 `katalyst_wp_db.client_documents`, cached in the `_katalyst_cloudflare_document` post meta |
| Enquiry activity (ID, service, budget, timeline, page path) | D1 `enquiry_events`; names, emails and messages stay in WordPress |
| Workers AI usage (action, model, duration, tokens) | D1 `ai_usage`, written by the Worker; prompts and output are not stored |

Records are namespaced by the WordPress host, so local (`localhost:8080`) and
production (`wp.katalyst.tech`) data never mix. The `katalyst-media` bucket
must stay private: do not enable its `r2.dev` URL or attach a public domain.

When the Worker is not configured, new client PDFs use
the enquiry module's MySQL table. Existing MySQL PDFs remain readable
until moved:

```bash
wp katalyst-cloudflare migrate-documents --dry-run
wp katalyst-cloudflare migrate-documents
```

**Tools → Katalyst Cloudflare** shows the Worker, D1 and R2 status and how many
PDFs remain in MySQL. Run the local end-to-end check with:

```bash
docker compose --profile tools run --rm -T wpcli eval-file scripts/test-cloudflare-storage.php
```

D1 schema changes live in `cloudflare/katalyst-ai-worker/migrations/`. Apply
them before deploying the Worker:

```bash
cd cloudflare/katalyst-ai-worker
npx wrangler d1 migrations apply katalyst_wp_db --remote
npm test
npm run deploy
```

Query the logs with, for example:

```bash
npx wrangler d1 execute katalyst_wp_db --remote \
  --command "SELECT service, COUNT(*) FROM enquiry_events GROUP BY service"
```

Create optimized, hashed production assets with:

```bash
npm run build
```

Vite writes the generated files and manifest to `dist/`. The theme reads
`dist/.vite/manifest.json` outside the local environment. The ignored `dist/`
directory must therefore be built by CI before deployment.

Useful commands:

```bash
docker compose ps
docker compose logs -f wordpress
docker compose --profile tools run --rm wpcli theme list
docker compose down
```

Docker volumes persist WordPress core, MySQL data, and local uploads. Running
`docker compose down` does not delete them. Use `docker compose down --volumes`
only when intentionally resetting all local WordPress data.

## Source boundary

Only owned application code belongs in Git:

```text
wp-content/
├── themes/custom-theme/
├── plugins/
└── mu-plugins/
```

Production deployments must target these owned paths and must not replace
WordPress core, `wp-config.php`, uploads, or database data.

## Production deployment

Pushes to `main` run `.github/workflows/deploy-production.yml`. The workflow:

1. Installs locked frontend dependencies with `npm ci`.
2. Builds optimized Vite and Tailwind assets.
3. Creates runtime-only theme (including its business modules), Katalyst AI,
   and admin MU-plugin artifacts.
4. Uploads them as immutable releases.
5. Switches each component to its release, with the MU compatibility bridge
   installed before the theme.
6. Checks the deployed editor/admin assets, the login page's generated stylesheet
   URL and the public pages, restoring the previous releases if a check fails.

The workflow connects as the restricted `wpdeploy` user. It can write only to
`/var/www/wp.katalyst.tech-deploy`; it cannot use `sudo` or read
`wp-config.php`. WordPress core, uploads, configuration, and database data are
outside the deployment path.

Katalyst AI remains the only standalone owned regular plugin. Its production
directory links to `/var/www/wp.katalyst.tech-deploy/plugins/katalyst-ai/current`.
Katalyst Admin remains a separate MU plugin for admin/login branding; its loader
and asset directory link to
`/var/www/wp.katalyst.tech-deploy/mu-plugins/katalyst-admin/current`.
Admin asset URLs use the public MU-plugin path rather than a release's filesystem
path. Production verification checks generated login asset URLs, services and
projects REST routes, the enquiry form, and the client portal stylesheet.

### Moving existing installations to theme-owned features

Services, projects, enquiries/client access and Cloudflare storage now live in
`themes/custom-theme/inc/` and load through `functions.php`. No separate activation
is needed. The existing post types, taxonomies, option names, document table,
metadata, shortcodes, REST routes and PHP namespaces remain unchanged. The AI
planner continues to use the same enquiry classes. Email transport and Cloudflare
credentials still require the same configuration.

On a fresh site, the enquiry module initializes its document table, administrator
permissions and client access page during `init`. Existing settings and records
are reused. Rewrite rules refresh once when this feature layout is first adopted
and after theme activation, rather than on every request. Switching to a different
theme stops these features; it does not delete their data.

For the managed production upgrade, Katalyst Admin includes an early compatibility
bridge. While the active parent theme contains `inc/features.php`, it excludes the
four retired plugins from loading and from the site's Plugins list. It leaves their
stored activation settings and old release files intact, so an immediate rollback
to the previous theme can load them again. Network administration still lists
network plugins, which may be needed by sites running other themes. Keep the bridge
and old releases through the rollback period.

For a manual theme upgrade without that MU bridge, deactivate the four old
standalone plugins before activating this theme. If they are accidentally left
active, guards avoid duplicate class declarations and display an administrator
notice; the old implementation continues serving that module until deactivated.
Do not deactivate Katalyst AI or the separately installed mail transport.

Run the isolated PHP lifecycle checks (no database required):

```bash
php scripts/test-theme-features.php
```

The existing local page-content and Cloudflare storage checks remain applicable.
