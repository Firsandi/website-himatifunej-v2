#!/usr/bin/env bash
set -euo pipefail

# ==============================================================================
# Safe cPanel Deploy + Auto Database Backup Script — Website HIMATIF V2
# Jalankan dari root repository cPanel:
#   bash scripts/deploy-cpanel.sh
# ==============================================================================

PHP_BIN="${PHP_BIN:-/usr/local/bin/ea-php83}"
BACKUP_DIR="storage/backups"
TIMESTAMP="$(date +%Y%m%d-%H%M%S)"

if [ ! -f artisan ] || [ ! -f .env ]; then
    echo "ERROR: Jalankan script ini dari folder root project Laravel (yang berisi artisan & .env)."
    exit 1
fi

echo "==> [1/5] Backup database MySQL sebelum deploy..."
mkdir -p "${BACKUP_DIR}"
DB_HOST=$(grep -E '^DB_HOST=' .env | cut -d '=' -f2- | tr -d '"' | tr -d "'")
DB_PORT=$(grep -E '^DB_PORT=' .env | cut -d '=' -f2- | tr -d '"' | tr -d "'" || echo "3306")
DB_DATABASE=$(grep -E '^DB_DATABASE=' .env | cut -d '=' -f2- | tr -d '"' | tr -d "'")
DB_USERNAME=$(grep -E '^DB_USERNAME=' .env | cut -d '=' -f2- | tr -d '"' | tr -d "'")
DB_PASSWORD=$(grep -E '^DB_PASSWORD=' .env | cut -d '=' -f2- | tr -d '"' | tr -d "'")

if command -v mysqldump >/dev/null 2>&1 && [ -n "${DB_DATABASE}" ]; then
    BACKUP_FILE="${BACKUP_DIR}/db-${DB_DATABASE}-${TIMESTAMP}.sql.gz"
    MYSQL_PWD="${DB_PASSWORD}" mysqldump -h "${DB_HOST:-127.0.0.1}" -P "${DB_PORT:-3306}" -u "${DB_USERNAME}" --single-transaction --quick "${DB_DATABASE}" | gzip > "${BACKUP_FILE}"
    echo "    Backup tersimpan: ${BACKUP_FILE}"
    # Simpan hanya 10 backup terbaru agar kuota cPanel tetap hemat
    ls -1t "${BACKUP_DIR}"/db-*.sql.gz 2>/dev/null | tail -n +11 | xargs -r rm -f
else
    echo "    PERINGATAN: mysqldump tidak tersedia atau DB_DATABASE kosong. Lanjut tanpa auto-dump."
fi

echo "==> [2/5] Menyimpan blok handler PHP cPanel di public/.htaccess (jika ada)..."
HTACCESS_HANDLER=""
if grep -q "BEGIN cPanel-generated handler" public/.htaccess 2>/dev/null; then
    HTACCESS_HANDLER=$(awk '/# php -- BEGIN cPanel-generated handler/,/# php -- END cPanel-generated handler/' public/.htaccess)
    git checkout -- public/.htaccess
fi

echo "==> [3/5] Pull perubahan terbaru dari origin/main..."
git pull origin main

if [ -n "${HTACCESS_HANDLER}" ] && ! grep -q "BEGIN cPanel-generated handler" public/.htaccess 2>/dev/null; then
    printf "\n%s\n" "${HTACCESS_HANDLER}" >> public/.htaccess
    echo "    Blok handler PHP cPanel di public/.htaccess berhasil dipulihkan."
fi

echo "==> [4/5] Menjalankan migrasi database..."
"${PHP_BIN}" artisan migrate --force

echo "==> [5/5] Membersihkan & membangun ulang cache Laravel..."
"${PHP_BIN}" artisan optimize:clear
"${PHP_BIN}" artisan optimize

echo "=============================================================================="
echo "DEPLOY SELESAI! Website & database sudah sinkron."
echo "=============================================================================="
