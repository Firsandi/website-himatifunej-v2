#!/usr/bin/env bash
set -euo pipefail

# ==============================================================================
# Seed Riwayat Plotting & Kepanitiaan (2024/2025 & 2025/2026) — HIMATIF V2
# Idempotent: aman dijalankan berulang di lokal (Docker) maupun cPanel produksi.
#
# Penggunaan dari root project:
#   bash scripts/seed-plotting-history.sh            # Jalankan 2024/2025 & 2025/2026
#   bash scripts/seed-plotting-history.sh --2024     # Hanya 2024/2025 (Angkatan 24)
#   bash scripts/seed-plotting-history.sh --2025     # Hanya 2025/2026
#   bash scripts/seed-plotting-history.sh --docker   # Paksa eksekusi via Docker
#   bash scripts/seed-plotting-history.sh --clear-cache
# ==============================================================================

DOCKER_CONTAINER="${DOCKER_CONTAINER:-himatif-v2-app}"
RUN_2024=false
RUN_2025=false
FORCE_DOCKER=false
CLEAR_CACHE=false

usage() {
    cat <<'EOF'
Penggunaan: bash scripts/seed-plotting-history.sh [opsi]

Opsi:
  --2024          Hanya jalankan Import2024Cohort24HistorySeeder (2024/2025)
  --2025          Hanya jalankan Import2025PlottingHistorySeeder (2025/2026)
  --docker        Paksa eksekusi via Docker container (default: himatif-v2-app)
  --clear-cache   Jalankan `php artisan optimize:clear` setelah seeding selesai
  -h, --help      Tampilkan bantuan ini

Jika --2024 dan --2025 tidak ditentukan, keduanya akan dijalankan sekaligus.
Override env opsional: PHP_BIN=/path/to/php, DOCKER_CONTAINER=nama-container
EOF
}

for arg in "$@"; do
    case "${arg}" in
        --2024) RUN_2024=true ;;
        --2025) RUN_2025=true ;;
        --docker) FORCE_DOCKER=true ;;
        --clear-cache) CLEAR_CACHE=true ;;
        -h|--help) usage; exit 0 ;;
        *)
            echo "ERROR: Opsi tidak dikenal: ${arg}" >&2
            usage
            exit 1
            ;;
    esac
done

if ! $RUN_2024 && ! $RUN_2025; then
    RUN_2024=true
    RUN_2025=true
fi

if [ ! -f artisan ]; then
    echo "ERROR: Jalankan script ini dari folder root project Laravel (yang berisi file artisan)." >&2
    exit 1
fi

run_artisan() {
    if [ "${EXEC_MODE}" = "docker" ]; then
        docker exec "${DOCKER_CONTAINER}" php artisan "$@"
    else
        "${PHP_BIN}" artisan "$@"
    fi
}

# Deteksi runtime PHP (cPanel ea-php83 -> php lokal -> Docker container)
EXEC_MODE="host"
if $FORCE_DOCKER; then
    EXEC_MODE="docker"
elif [ -n "${PHP_BIN:-}" ] && [ -x "${PHP_BIN}" ]; then
    EXEC_MODE="host"
elif [ -x /usr/local/bin/ea-php83 ]; then
    PHP_BIN="/usr/local/bin/ea-php83"
elif command -v php >/dev/null 2>&1; then
    PHP_BIN="$(command -v php)"
elif command -v docker >/dev/null 2>&1 && docker ps --format '{{.Names}}' 2>/dev/null | grep -qx "${DOCKER_CONTAINER}"; then
    EXEC_MODE="docker"
else
    echo "ERROR: Tidak menemukan PHP (ea-php83 / php) maupun container Docker '${DOCKER_CONTAINER}' yang sedang berjalan." >&2
    exit 1
fi

if [ "${EXEC_MODE}" = "docker" ]; then
    echo "==> Runtime: Docker container (${DOCKER_CONTAINER})"
else
    echo "==> Runtime: ${PHP_BIN}"
fi

if $RUN_2024; then
    echo "==> Menjalankan Import2024Cohort24HistorySeeder (Periode 2024 / 2025)..."
    run_artisan db:seed --class=Import2024Cohort24HistorySeeder --force
fi

if $RUN_2025; then
    echo "==> Menjalankan Import2025PlottingHistorySeeder (Periode 2025 / 2026)..."
    run_artisan db:seed --class=Import2025PlottingHistorySeeder --force
fi

if $CLEAR_CACHE; then
    echo "==> Membersihkan cache aplikasi..."
    run_artisan optimize:clear
fi

echo "=============================================================================="
echo "SEED RIWAYAT PLOTTING SELESAI!"
echo "=============================================================================="
