#!/usr/bin/env bash
set -euo pipefail

# ==============================================================================
# Safe cPanel Deploy + Auto Database Backup Script — Website HIMATIF UNEJ
# Mendukung Domain Utama (produksi, branch main) & Staging/v2 (branch opsional):
#   Produksi (himatifunej.my.id)    : bash scripts/deploy-cpanel.sh
#   Staging  (v2.himatifunej.my.id) : bash scripts/deploy-cpanel.sh Firsandi
# ==============================================================================

PHP_BIN="${PHP_BIN:-/usr/local/bin/ea-php83}"
DEPLOY_BRANCH="${1:-${DEPLOY_BRANCH:-main}}"
BACKUP_DIR="storage/backups"
TIMESTAMP="$(date +%Y%m%d-%H%M%S)"

if [ ! -f artisan ] || [ ! -f .env ]; then
    echo "ERROR: Jalankan script ini dari folder root project Laravel (yang berisi artisan & .env)."
    exit 1
fi

read_env() {
    local key="$1"
    local default="${2:-}"
    local val
    val=$(grep -E "^${key}=" .env | tail -n 1 | cut -d '=' -f2- | tr -d '"' | tr -d "'" || true)
    if [ -n "${val}" ]; then
        printf '%s' "${val}"
    else
        printf '%s' "${default}"
    fi
}

APP_URL_VAL="$(read_env APP_URL 'unknown')"
APP_ENV_VAL="$(read_env APP_ENV 'unknown')"
DB_HOST="$(read_env DB_HOST '127.0.0.1')"
DB_PORT="$(read_env DB_PORT '3306')"
DB_DATABASE="$(read_env DB_DATABASE '')"
DB_USERNAME="$(read_env DB_USERNAME '')"
DB_PASSWORD="$(read_env DB_PASSWORD '')"

echo "=============================================================================="
echo "DEPLOY HIMATIF UNEJ"
echo "  Target URL : ${APP_URL_VAL} (${APP_ENV_VAL})"
echo "  Database   : ${DB_DATABASE:-'(tidak diset)'}"
echo "  Branch     : origin/${DEPLOY_BRANCH}"
echo "  Path       : $(pwd)"
echo "=============================================================================="

echo "==> [1/6] Backup database MySQL sebelum deploy..."
mkdir -p "${BACKUP_DIR}"
if command -v mysqldump >/dev/null 2>&1 && [ -n "${DB_DATABASE}" ]; then
    BACKUP_FILE="${BACKUP_DIR}/db-${DB_DATABASE}-${TIMESTAMP}.sql.gz"
    MYSQL_PWD="${DB_PASSWORD}" mysqldump -h "${DB_HOST}" -P "${DB_PORT}" -u "${DB_USERNAME}" --single-transaction --quick "${DB_DATABASE}" | gzip > "${BACKUP_FILE}"
    echo "    Backup tersimpan: ${BACKUP_FILE}"
    # Simpan 5 backup lokal terbaru agar kuota cPanel hemat (arsip jangka panjang di Backblaze B2)
    ls -1t "${BACKUP_DIR}"/db-*.sql.gz 2>/dev/null | tail -n +6 | xargs -r rm -f
else
    echo "    PERINGATAN: mysqldump tidak tersedia atau DB_DATABASE kosong. Lanjut tanpa auto-dump."
fi

echo "==> [2/6] Menyimpan blok handler PHP cPanel di public/.htaccess (jika ada)..."
HTACCESS_HANDLER=""
if grep -q "BEGIN cPanel-generated handler" public/.htaccess 2>/dev/null; then
    HTACCESS_HANDLER=$(awk '/# php -- BEGIN cPanel-generated handler/,/# php -- END cPanel-generated handler/' public/.htaccess)
    git checkout -- public/.htaccess
fi

echo "==> [3/6] Pull perubahan terbaru dari origin/${DEPLOY_BRANCH}..."
git pull origin "${DEPLOY_BRANCH}"

if [ -n "${HTACCESS_HANDLER}" ] && ! grep -q "BEGIN cPanel-generated handler" public/.htaccess 2>/dev/null; then
    printf "\n%s\n" "${HTACCESS_HANDLER}" >> public/.htaccess
    echo "    Blok handler PHP cPanel di public/.htaccess berhasil dipulihkan."
fi

echo "==> [4/6] Memastikan symlink public/storage tersedia..."
if [ ! -L public/storage ] && [ ! -e public/storage ]; then
    "${PHP_BIN}" artisan storage:link || true
fi

echo "==> [5/6] Menjalankan migrasi database..."
"${PHP_BIN}" artisan migrate --force

echo "==> [6/6] Membersihkan & membangun ulang cache Laravel..."
"${PHP_BIN}" artisan optimize:clear
"${PHP_BIN}" artisan optimize

COMMIT_SHORT="$(git rev-parse --short HEAD 2>/dev/null || echo 'unknown')"
echo "=============================================================================="
echo "DEPLOY SELESAI! (${APP_URL_VAL} @ ${COMMIT_SHORT})"
echo "=============================================================================="
