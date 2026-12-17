#!/usr/bin/env bash
set -euo pipefail

if [[ $# -lt 1 ]]; then
    echo "Usage: $0 <backup.sql.gz> [target_database]" >&2
    exit 1
fi

BACKUP_FILE="$1"
if [[ ! -f "$BACKUP_FILE" ]]; then
    echo "Backup file not found: $BACKUP_FILE" >&2
    exit 1
fi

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
TARGET_DB="${2:-${DB_DATABASE:-fashion_store}}"
DB_USER="${DB_USERNAME:-fashion_user}"
DB_PASS="${DB_PASSWORD:-}"

MYSQL_PWD="$DB_PASS" mysql --host="$DB_HOST" --port="$DB_PORT" --user="$DB_USER" \
    -e "CREATE DATABASE IF NOT EXISTS \`${TARGET_DB}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

gunzip -c "$BACKUP_FILE" | MYSQL_PWD="$DB_PASS" mysql --host="$DB_HOST" --port="$DB_PORT" --user="$DB_USER" "$TARGET_DB"

echo "RESTORE_OK: $TARGET_DB"
