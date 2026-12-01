#!/usr/bin/env bash
set -euo pipefail

APP_DIR="${APP_DIR:-$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)}"
BACKUP_ROOT="${BACKUP_ROOT:-${APP_DIR}/backups}"
BACKUP_DATE="$(date +%Y%m%d_%H%M%S)"
BACKUP_DIR="${BACKUP_ROOT}/backup_${BACKUP_DATE}"

if [ -f "${APP_DIR}/.env" ]; then
    set -a
    # shellcheck disable=SC1091
    source "${APP_DIR}/.env"
    set +a
fi

DB_DATABASE="${DB_DATABASE:-request_crm}"
DB_USERNAME="${DB_USERNAME:-request_crm}"
DB_PASSWORD="${DB_PASSWORD:-}"
GOOGLE_CREDS_REL="${GOOGLE_SERVICE_ACCOUNT_JSON:-storage/app/private/google-credentials.json}"
GOOGLE_CREDS_PATH="${APP_DIR}/${GOOGLE_CREDS_REL}"

mkdir -p "$BACKUP_DIR"

echo "Backup directory: $BACKUP_DIR"

if [ -n "$DB_PASSWORD" ]; then
    echo "Dumping MySQL database (${DB_DATABASE})..."
    docker compose -f "${APP_DIR}/compose.yaml" exec -T mysql \
        mysqldump -u "${DB_USERNAME}" -p"${DB_PASSWORD}" "${DB_DATABASE}" \
        > "${BACKUP_DIR}/${DB_DATABASE}.sql"
else
    echo "Skipping MySQL dump: DB_PASSWORD is not set."
fi

if [ -f "${APP_DIR}/.env" ]; then
    cp "${APP_DIR}/.env" "${BACKUP_DIR}/.env.backup"
fi

if [ -f "${GOOGLE_CREDS_PATH}" ]; then
    cp "${GOOGLE_CREDS_PATH}" "${BACKUP_DIR}/$(basename "${GOOGLE_CREDS_PATH}")"
fi

if [ -d "${APP_DIR}/storage/app" ]; then
    tar -czf "${BACKUP_DIR}/storage_app.tar.gz" -C "${APP_DIR}" storage/app
fi

echo "Backup completed:"
ls -lh "$BACKUP_DIR"
