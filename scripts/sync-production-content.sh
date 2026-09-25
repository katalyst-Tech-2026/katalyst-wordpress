#!/usr/bin/env bash

set -euo pipefail

usage() {
  cat <<'EOF'
Usage: scripts/sync-production-content.sh [--dry-run] [--yes]

Synchronize published public content from production into local WordPress.

Options:
  --dry-run  Export and validate the content bundle without changing local data.
  --yes      Skip the confirmation prompt after validation.
  --help     Show this help.

Optional environment overrides:
  KATALYST_PRODUCTION_URL
  KATALYST_PRODUCTION_SSH_TARGET
  KATALYST_PRODUCTION_SSH_KEY
  KATALYST_PRODUCTION_WORDPRESS_ROOT
EOF
}

fail() {
  printf 'Error: %s\n' "$*" >&2
  exit 1
}

dry_run=false
assume_yes=false

while (($#)); do
  case "$1" in
    --dry-run)
      dry_run=true
      ;;
    --yes)
      assume_yes=true
      ;;
    --help|-h)
      usage
      exit 0
      ;;
    *)
      usage >&2
      fail "Unknown option: $1"
      ;;
  esac
  shift
done

script_dir="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
repo_root="$(cd -- "$script_dir/.." && pwd)"
exporter="$script_dir/export-production-content.php"
importer="$script_dir/import-production-content.php"

production_url="${KATALYST_PRODUCTION_URL:-https://wp.katalyst.tech}"
ssh_target="${KATALYST_PRODUCTION_SSH_TARGET:-azureuser@51.132.37.120}"
ssh_key="${KATALYST_PRODUCTION_SSH_KEY:-$HOME/.ssh/wordpress-azure-test}"
wordpress_root="${KATALYST_PRODUCTION_WORDPRESS_ROOT:-/var/www/wp.katalyst.tech}"

case "$ssh_key" in
  "~/"*)
    ssh_key="$HOME/${ssh_key#\~/}"
    ;;
esac

[[ "$ssh_target" =~ ^[A-Za-z0-9._-]+@[A-Za-z0-9._:-]+$ ]] \
  || fail "KATALYST_PRODUCTION_SSH_TARGET contains unsupported characters."
[[ "$wordpress_root" =~ ^/[A-Za-z0-9._/-]+$ ]] \
  || fail "KATALYST_PRODUCTION_WORDPRESS_ROOT must be an absolute path without spaces."

for command in docker ssh jq; do
  command -v "$command" >/dev/null 2>&1 || fail "Required command not found: $command"
done

[[ -r "$ssh_key" ]] || fail "Production SSH key is not readable: $ssh_key"
[[ -r "$exporter" && -r "$importer" ]] || fail "The sync helper scripts are missing."
[[ -f "$repo_root/.env" ]] || fail "Create the local .env file before syncing."

docker info >/dev/null 2>&1 || fail "Docker is not running."

cd "$repo_root"

if ! docker compose ps --status running --services | grep -qx 'wordpress'; then
  fail "Local WordPress is not running. Start it with: docker compose up -d"
fi

umask 077
bundle="$(mktemp "${TMPDIR:-/tmp}/katalyst-production-content.XXXXXX")"
trap 'rm -f "$bundle"' EXIT

ssh_options=(
  -o BatchMode=yes
  -o IdentitiesOnly=yes
  -o StrictHostKeyChecking=yes
  -i "$ssh_key"
)

printf 'Exporting public content from %s...\n' "$production_url"
ssh "${ssh_options[@]}" "$ssh_target" \
  "sudo -n -u www-data env WORDPRESS_ROOT='$wordpress_root' php -d display_errors=stderr" \
  < "$exporter" > "$bundle"

jq -e --arg expected_url "${production_url%/}/" '
  .schema_version == 1
  and .source.home_url == $expected_url
  and (.posts | type == "array")
  and (.media | type == "array")
  and (.terms | type == "array")
  and (.menus | type == "array")
' "$bundle" >/dev/null || fail "The production content bundle failed validation."

# The bundle contains public content only; allow the non-root WP-CLI container user to read it.
chmod 0644 "$bundle"

printf 'Exported %s posts/pages, %s terms, %s media files, and %s menus.\n' \
  "$(jq '.posts | length' "$bundle")" \
  "$(jq '.terms | length' "$bundle")" \
  "$(jq '.media | length' "$bundle")" \
  "$(jq '.menus | length' "$bundle")"

bundle_path="$(cd -- "$(dirname -- "$bundle")" && pwd)/$(basename -- "$bundle")"
container_bundle='/tmp/katalyst-production-content.json'

run_import() {
  local import_dry_run="$1"

  docker compose --profile tools run --rm -T \
    --volume "$bundle_path:$container_bundle:ro" \
    --env "KATALYST_SYNC_BUNDLE=$container_bundle" \
    --env "KATALYST_SYNC_DRY_RUN=$import_dry_run" \
    wpcli eval-file scripts/import-production-content.php
}

printf 'Validating the bundle against local WordPress...\n'
run_import 1

if "$dry_run"; then
  exit 0
fi

if ! "$assume_yes"; then
  if [[ ! -t 0 ]]; then
    fail "Confirmation requires a terminal. Re-run with --yes after reviewing a dry run."
  fi

  printf '\nThis will update matching local public content and the synchronized menus.\n'
  printf 'Local users, enquiries, credentials, drafts, and local-only content are not changed.\n'
  read -r -p 'Continue? [y/N] ' response
  [[ "$response" =~ ^[Yy]$ ]] || fail "Sync cancelled."
fi

printf 'Synchronizing production content into local WordPress...\n'
run_import 0
