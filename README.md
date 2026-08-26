# Custom WordPress

A custom WordPress application with owned code under `wp-content`. WordPress
core, databases, generated uploads, secrets, and dependencies stay outside Git.

## Local development

Requirements:

- Docker Desktop
- Git
- Node.js (required when the Vite toolchain is added)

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
