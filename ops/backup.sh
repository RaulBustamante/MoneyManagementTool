#!/usr/bin/env bash
# Solvencia · encrypted daily backup of the database (D-12, NFR-06).
# Public-key encryption: this server can write backups but never read them; the private key lives off the server.
# Installed as a root-owned COPY at /usr/local/sbin/solvencia-backup (700). Restore: docs/ENTORNO.md.
set -euo pipefail
umask 077
BACKUP_DIR=/var/backups/solvencia
PUBLIC_KEY=/etc/solvencia/backup-public.asc
REMOTE=solvencia-offsite                   # rclone remote; the off-site copy starts by itself once it exists
KEEP_DAYS=30
MIN_FREE_KB=$((3 * 1024 * 1024))           # never fill the shared disk
STAMP=$(date -u +%Y%m%d-%H%M)

alert() { echo "$(date -u +%FT%TZ) FAIL: $1"; }
trap 'alert "line $LINENO"' ERR

[ -s "$PUBLIC_KEY" ] || { alert "missing $PUBLIC_KEY"; exit 1; }
mkdir -p "$BACKUP_DIR"
free_kb=$(df --output=avail -k "$BACKUP_DIR" | tail -n1 | tr -d ' ')
[ "$free_kb" -gt "$MIN_FREE_KB" ] || { alert "low disk: ${free_kb} KB free"; exit 1; }

TMP=$(mktemp -p "$BACKUP_DIR" .partial.XXXXXX)
trap 'rm -f "$TMP"' EXIT

# InnoDB consistent snapshot without locking the app.
mysqldump --defaults-file=/etc/mysql/debian.cnf --single-transaction --routines --triggers \
          --no-tablespaces --set-gtid-purged=OFF --default-character-set=utf8mb4 solvencia \
  | gzip -9 \
  | gpg --batch --yes --no-tty --trust-model always --recipient-file "$PUBLIC_KEY" --encrypt -o "$TMP"
mv "$TMP" "$BACKUP_DIR/solvencia-db-$STAMP.sql.gz.gpg"

find "$BACKUP_DIR" -maxdepth 1 -name 'solvencia-db-*.sql.gz.gpg' -mtime +"$KEEP_DAYS" -delete

if command -v rclone >/dev/null 2>&1 && rclone listremotes 2>/dev/null | grep -qx "${REMOTE}:"; then
  rclone copy "$BACKUP_DIR" "${REMOTE}:solvencia-respaldos" --max-age 8d --exclude '.partial.*'
  rclone delete "${REMOTE}:solvencia-respaldos" --min-age "${KEEP_DAYS}d"
fi

echo "$(date -u +%FT%TZ) ok $(du -sh "$BACKUP_DIR" | cut -f1)"
