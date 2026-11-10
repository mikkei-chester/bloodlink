#!/usr/bin/env bash
#
# BloodLink: nightly backup of the database and the private uploads, kept 14 days.
#
# Installed by provision.sh as /usr/local/sbin/bloodlink-backup and run by /etc/cron.d/bloodlink
# as root. Run it by hand any time:   sudo /usr/local/sbin/bloodlink-backup
#
# The database and storage/app/private belong together: the rows point at the files, and the
# files mean nothing without the rows. Each run writes both with the same timestamp.
# Restoring: docs/DEPLOYMENT.md, "Restore from a backup".
#
# These files hold names, blood types, ID cards and licences. Keep them private, and keep a
# copy OFF this server (see the offsite hook at the bottom): a backup on the same disk does not
# survive the server being lost or breached.

set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/bloodlink}"
BACKUP_DIR="${BACKUP_DIR:-/var/backups/bloodlink}"
KEEP_DAYS="${KEEP_DAYS:-14}"

STAMP="$(date -u +%Y%m%d-%H%M%S)"
umask 077
install -d -m 700 "$BACKUP_DIR"

# Read one value from .env without executing the file.
env_value() {
    local line
    line="$(grep -E "^$1=" "$APP_DIR/.env" | tail -n 1 || true)"
    line="${line#*=}"
    line="${line%\"}"; line="${line#\"}"
    line="${line%\'}"; line="${line#\'}"
    printf '%s' "$line"
}

DB_HOST="$(env_value DB_HOST)";         DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="$(env_value DB_PORT)";         DB_PORT="${DB_PORT:-3306}"
DB_DATABASE="$(env_value DB_DATABASE)"
DB_USERNAME="$(env_value DB_USERNAME)"
DB_PASSWORD="$(env_value DB_PASSWORD)"

if [[ -z "$DB_DATABASE" || -z "$DB_USERNAME" ]]; then
    echo "DB_DATABASE or DB_USERNAME missing from $APP_DIR/.env" >&2
    exit 1
fi

# Password in a temporary option file, so it never shows in the process list.
MYCNF="$(mktemp)"
trap 'rm -f "$MYCNF"' EXIT
cat > "$MYCNF" <<EOF
[client]
host=${DB_HOST}
port=${DB_PORT}
user=${DB_USERNAME}
password="${DB_PASSWORD}"
EOF

DB_FILE="$BACKUP_DIR/bloodlink-db-$STAMP.sql.gz"
FILES_FILE="$BACKUP_DIR/bloodlink-files-$STAMP.tar.gz"
ENV_FILE="$BACKUP_DIR/bloodlink-env-$STAMP"

# --single-transaction: a consistent snapshot of InnoDB tables without locking the site.
# --no-tablespaces: the app user has no PROCESS privilege and does not need it.
mysqldump --defaults-extra-file="$MYCNF" \
    --single-transaction --quick --routines --triggers --no-tablespaces \
    --default-character-set=utf8mb4 \
    "$DB_DATABASE" | gzip -9 > "$DB_FILE.part"
mv "$DB_FILE.part" "$DB_FILE"

# Uploaded documents and profile pictures (the private `local` disk).
tar -czf "$FILES_FILE.part" -C "$APP_DIR/storage/app" private
mv "$FILES_FILE.part" "$FILES_FILE"

# .env holds APP_KEY and the passwords; without APP_KEY a restored site signs everyone out.
cp "$APP_DIR/.env" "$ENV_FILE"

# Check the dump is complete (mysqldump writes this line last).
if ! gzip -cd "$DB_FILE" | tail -n 1 | grep -q 'Dump completed'; then
    echo "Database dump $DB_FILE looks incomplete." >&2
    exit 1
fi

find "$BACKUP_DIR" -maxdepth 1 -type f -name 'bloodlink-*' -mtime +"$((KEEP_DAYS - 1))" -delete

echo "$(date -u '+%F %T') backup ok: $(du -h "$DB_FILE" | cut -f1) database, $(du -h "$FILES_FILE" | cut -f1) files"

# ----------------------------------------------------------------------------
# Offsite copy (recommended). Pick one, set it up once, and uncomment.
#
# rclone to any cloud storage (Backblaze B2, Google Drive, Cloudflare R2 ...):
#   apt install rclone && rclone config        # create a remote called "offsite"
# rclone copy "$BACKUP_DIR" offsite:bloodlink-backups --include "*$STAMP*"
#
# Or another machine you control, over SSH (key login for root to that machine):
# scp "$DB_FILE" "$FILES_FILE" "$ENV_FILE" backup@203.0.113.20:/srv/backups/bloodlink/
#
# Encrypt before it leaves the server if the destination is not yours, for example:
#   gpg --batch --symmetric --cipher-algo AES256 --passphrase-file /root/.backup-passphrase "$DB_FILE"
# ----------------------------------------------------------------------------
