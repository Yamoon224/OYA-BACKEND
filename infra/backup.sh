#!/bin/sh
# Encrypted daily dump of the database (spec sections 9 and 11).
#   BACKUP_PASSPHRASE=... DB_HOST=... DB_DATABASE=... DB_USERNAME=... DB_PASSWORD=... sh infra/backup.sh /backups
# Restore:
#   openssl enc -d -aes-256-cbc -pbkdf2 -pass env:BACKUP_PASSPHRASE -in FILE.sql.gz.enc | gunzip | mysql DATABASE
# Losing at most 15 minutes also needs the binary log of the server to be kept and copied
# elsewhere (point in time recovery): a daily dump alone does not give it.
set -eu
: "${BACKUP_PASSPHRASE:?is required}" "${DB_DATABASE:?is required}"
target="${1:?destination folder}/${DB_DATABASE}-$(date -u +%Y%m%dT%H%M%SZ).sql.gz.enc"
dump="$(mktemp)"
trap 'rm -f "$dump"' EXIT

# Written apart first, so that a failed dump is never taken for a backup.
MYSQL_PWD="${DB_PASSWORD:-}" mysqldump --single-transaction --no-tablespaces \
    -h "${DB_HOST:-127.0.0.1}" -u "${DB_USERNAME:-root}" "$DB_DATABASE" > "$dump"
gzip -c "$dump" | openssl enc -aes-256-cbc -pbkdf2 -salt -pass env:BACKUP_PASSPHRASE -out "$target"
echo "$target"
