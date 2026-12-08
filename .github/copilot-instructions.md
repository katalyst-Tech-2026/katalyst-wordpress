# Project infrastructure

This project uses a single Azure VM for WordPress.

- Azure subscription: `Visual Studio Enterprise Subscription`
- Resource group: `wordpress-test-rg`
- Region: `uksouth`
- VM: `wordpress-ubuntu-01`
- Public IP: `51.132.37.120`
- Site: `https://wp.katalyst.tech`
- SSH user: `azureuser`
- SSH identity: `~/.ssh/wordpress-azure-test`
- SSH command: `ssh -i ~/.ssh/wordpress-azure-test azureuser@51.132.37.120`
- WordPress root: `/var/www/wp.katalyst.tech`
- WordPress config: `/var/www/wp.katalyst.tech/wp-config.php`
- Deployment user: `wpdeploy` (no sudo)
- Deployment root: `/var/www/wp.katalyst.tech-deploy`
- Deployment workflow: `.github/workflows/deploy-production.yml`
- Local deployment key reference: `~/.ssh/katalyst-wordpress-deploy`

The Azure CLI login is stored in the user's local Azure CLI profile. The SSH
private key stays in `~/.ssh` and must never be copied into this project.
Database credentials stay server-side in `wp-config.php`; read them with `sudo`
over SSH only when a task requires them. Never print, commit, or copy those
credentials into project files.

GitHub Actions stores the production host, user, private deployment key, and
verified SSH host keys as repository secrets. Never copy those secret values
into tracked files. Production deploys the theme (including services, projects,
enquiries and Cloudflare modules), the separate Katalyst AI plugin and Katalyst
Admin MU plugin. Each component switches to a versioned release; the theme uses
`/var/www/wp.katalyst.tech-deploy/current`. The MU plugin's compatibility bridge
must deploy before the theme to prevent legacy feature plugins loading twice.

The server runs Ubuntu 24.04 LTS, Nginx, PHP 8.3 FPM, MariaDB, UFW, Fail2ban,
unattended security updates, and Certbot automatic TLS renewal. WordPress is
installed and initialized. Its administrator credentials are intentionally not
stored in the project; use SSH-based administration when possible.

## Engineering direction

- Treat `wp-content` as the source-controlled application boundary.
- Keep WordPress core, uploads, caches, databases, secrets, and dependencies out
  of Git and out of deployment synchronization.
- Build the custom theme with PHP templates, Tailwind CSS, Vite, and modern
  vanilla JavaScript. Do not add React unless a feature genuinely requires it.
- Use Docker for local WordPress development.
- Deploy only owned themes, custom plugins, MU plugins, and production build
  artifacts.
- The current remote site is `wp.katalyst.tech`. A separate
  `dev.kats.com.ng` Cloudflare-backed staging hostname is a future target, not
  the current local development URL.
- Prefer simple custom functionality over unnecessary builders, large themes,
  plugins, frameworks, or infrastructure.
