#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
if [[ -f "$ROOT_DIR/.env" ]]; then
    while IFS='=' read -r k v; do
        v="${v%\"}"
        v="${v#\"}"
        case "$k" in
            DB_HOST|DB_PORT|DB_DATABASE|DB_USERNAME|DB_PASSWORD)
                export "$k=$v"
                ;;
        esac
    done < <(grep -E '^(DB_HOST|DB_PORT|DB_DATABASE|DB_USERNAME|DB_PASSWORD)=' "$ROOT_DIR/.env" || true)
fi

DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-3306}"
DB_NAME="${1:-${DB_DATABASE:-fashion_store}}"
DB_USER="${DB_USERNAME:-fashion_user}"
DB_PASS="${DB_PASSWORD:-}"
BACKUP_DIR="$ROOT_DIR/storage/backups"
mkdir -p "$BACKUP_DIR"

TS="$(date -u +%Y%m%d_%H%M%S)"
OUT_FILE="${2:-$BACKUP_DIR/${DB_NAME}_${TS}.sql.gz}"

MYSQL_PWD="$DB_PASS" mysqldump \
    --host="$DB_HOST" \
    --port="$DB_PORT" \
    --user="$DB_USER" \
    --single-transaction \
    --routines \
    --triggers \
    --set-gtid-purged=OFF \
    --no-tablespaces \
    "$DB_NAME" | gzip -c > "$OUT_FILE"

if [[ ! -s "$OUT_FILE" ]]; then
    echo "Backup file is empty: $OUT_FILE" >&2
    exit 1
fi

echo "BACKUP_OK: $OUT_FILE"
