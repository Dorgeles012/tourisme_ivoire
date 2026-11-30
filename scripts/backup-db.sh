#!/usr/bin/env bash
set -Eeuo pipefail

# Secure, timestamped MySQL backup. Configure DB_HOST/DB_PORT/DB_DATABASE/
# DB_USERNAME/DB_PASSWORD and BACKUP_DIR in the environment before running.
for name in DB_DATABASE DB_USERNAME DB_PASSWORD; do
  if [[ -z "${!name:-}" ]]; then echo "Missing required environment variable: $name" >&2; exit 2; fi
done

backup_dir="${BACKUP_DIR:-$(dirname "$0")/../storage/backups}"
mkdir -p -- "$backup_dir"
chmod 700 "$backup_dir"
timestamp="$(date -u +%Y%m%dT%H%M%SZ)"
target="$backup_dir/${DB_DATABASE}_${timestamp}.sql.gz"
defaults_file="$(mktemp)"
trap 'rm -f -- "$defaults_file"' EXIT
chmod 600 "$defaults_file"
escape_mysql_option() { local value="$1"; value=${value//\\/\\\\}; value=${value//\"/\\\"}; printf '%s' "$value"; }
{
  printf '[client]\n'
  printf 'host="%s"\n' "$(escape_mysql_option "${DB_HOST:-127.0.0.1}")"
  printf 'port=%s\n' "${DB_PORT:-3306}"
  printf 'user="%s"\n' "$(escape_mysql_option "$DB_USERNAME")"
  printf 'password="%s"\n' "$(escape_mysql_option "$DB_PASSWORD")"
} > "$defaults_file"

if ! mysqldump --defaults-extra-file="$defaults_file" --single-transaction --quick --routines --triggers --default-character-set=utf8mb4 "$DB_DATABASE" | gzip -c > "$target"; then
  rm -f -- "$target"
  echo 'Database backup failed.' >&2
  exit 1
fi
chmod 600 "$target"
echo "Backup created: $target"
