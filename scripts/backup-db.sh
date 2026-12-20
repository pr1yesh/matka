#!/usr/bin/env bash
set -Eeuo pipefail

mkdir -p backups

stamp=$(date '+%Y%m%d-%H%M%S')
backup="backups/matka-${stamp}.sql.gz"

mysqldump --host="${DB_HOST:-127.0.0.1}" \
  --port="${DB_PORT:-3306}" \
  --user="${DB_USERNAME:?DB_USERNAME is required}" \
  --password="${DB_PASSWORD:-}" \
  "${DB_DATABASE:?DB_DATABASE is required}" \
  | gzip > "$backup"

printf 'Database backup created: %s\n' "$backup"
