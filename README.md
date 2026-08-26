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

Initialize WordPress and activate the custom theme:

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
```

Open <http://localhost:8080>. Local-only administrator details are stored in
the ignored `.env` file.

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
environment. It creates Home, Services, Work, About, Insights and Contact using
the theme's reusable Gutenberg patterns.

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
3. Creates a runtime-only theme artifact.
4. Uploads it as an immutable release.
5. Atomically points the production theme at that release.
6. Checks the deployed asset and public site, restoring the previous release if
   either check fails.

The workflow connects as the restricted `wpdeploy` user. It can write only to
`/var/www/wp.katalyst.tech-deploy`; it cannot use `sudo` or read
`wp-config.php`. WordPress core, uploads, configuration, and database data are
outside the deployment path.
