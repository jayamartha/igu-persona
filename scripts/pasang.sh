#!/usr/bin/env bash
# Pemasangan PERSONA (igu-persona) di server Linux / cPanel.
#
# Contoh:
#   bash scripts/pasang.sh --mode=demo --url=https://demo.contoh.id \
#        --db-name=persona --db-user=persona --db-pass='rahasia'
#
#   bash scripts/pasang.sh --mode=produksi --url=https://hr.perusahaan.co.id \
#        --db-name=persona --db-user=persona --db-pass='rahasia' \
#        --admin-email=hrd@perusahaan.co.id --grup="Grup Usaha ABC"
#
# Opsi yang tidak diberikan akan ditanyakan. Jalankan dari folder aplikasi.
set -euo pipefail

MODE="" URL="" DB_HOST="127.0.0.1" DB_PORT="3306" DB_NAME="" DB_USER="" DB_PASS="" ADMIN_EMAIL="" GRUP="" YES=0
for arg in "$@"; do
  case "$arg" in
    --mode=*) MODE="${arg#*=}" ;;
    --url=*) URL="${arg#*=}" ;;
    --db-host=*) DB_HOST="${arg#*=}" ;;
    --db-port=*) DB_PORT="${arg#*=}" ;;
    --db-name=*) DB_NAME="${arg#*=}" ;;
    --db-user=*) DB_USER="${arg#*=}" ;;
    --db-pass=*) DB_PASS="${arg#*=}" ;;
    --admin-email=*) ADMIN_EMAIL="${arg#*=}" ;;
    --grup=*) GRUP="${arg#*=}" ;;
    -y|--yes) YES=1 ;;
    -h|--help) sed -n 2,13p "$0"; exit 0 ;;
    *) echo "Opsi tidak dikenal: $arg" >&2; exit 1 ;;
  esac
done

langkah() { printf '\n\033[1;32m==> %s\033[0m\n' "$*"; }
gagal() { printf '\033[1;31mGAGAL: %s\033[0m\n' "$*" >&2; exit 1; }
tanya() { local v; read -r -p "$1: " v; printf '%s' "$v"; }

cd "$(dirname "$0")/.."
[ -f artisan ] || gagal "Jalankan skrip ini dari dalam folder igu-persona."

# 1. Pilihan dasar
[ -n "$MODE" ] || MODE=$(tanya "Mode pemasangan (demo/produksi)")
[[ "$MODE" == "demo" || "$MODE" == "produksi" ]] || gagal "--mode harus demo atau produksi."
[ -n "$URL" ] || URL=$(tanya "Alamat aplikasi (mis. https://hr.perusahaan.co.id)")
[ -n "$DB_NAME" ] || DB_NAME=$(tanya "Nama database MySQL")
[ -n "$DB_USER" ] || DB_USER=$(tanya "Pengguna database")
if [ -z "$DB_PASS" ]; then read -r -s -p "Kata sandi database: " DB_PASS; echo; fi
if [ "$MODE" = "produksi" ]; then
  [ -n "$ADMIN_EMAIL" ] || ADMIN_EMAIL=$(tanya "Email admin pertama")
  [ -n "$GRUP" ] || GRUP=$(tanya "Nama grup usaha (tampil di aplikasi)")
fi

# 2. Prasyarat
langkah "Memeriksa PHP, Composer, dan ekstensi"
command -v php >/dev/null || gagal "PHP tidak ditemukan. Butuh PHP 8.3 atau lebih baru."
php -r 'exit(version_compare(PHP_VERSION, "8.3.0", ">=") ? 0 : 1);' || gagal "PHP $(php -r 'echo PHP_VERSION;') terlalu lama. Butuh 8.3+."
for ext in pdo_mysql mbstring gd zip intl fileinfo openssl; do
  php -m | grep -qi "^$ext\$" || gagal "Ekstensi PHP '$ext' belum aktif."
done
command -v composer >/dev/null || gagal "Composer tidak ditemukan (https://getcomposer.org)."
echo "PHP $(php -r 'echo PHP_VERSION;'), Composer siap."

# 3. Dependensi
langkah "Memasang dependensi PHP"
if [ "$MODE" = "produksi" ]; then
  composer install --no-dev --optimize-autoloader --no-interaction
else
  composer install --no-interaction
fi

# 4. Berkas .env
langkah "Menyiapkan .env"
if [ -f .env ] && [ "$YES" -ne 1 ]; then
  read -r -p ".env sudah ada. Timpa? (y/T) " jw; [[ "$jw" =~ ^[yY]$ ]] || gagal "Dibatalkan, .env tidak diubah."
fi
cp .env.example .env
setenv() { # setenv KUNCI NILAI : ganti atau tambah baris di .env
  local k="$1" v="$2"
  v="${v//\\/\\\\}"; v="${v//&/\\&}"; v="${v//|/\\|}"
  if grep -q "^$k=" .env; then sed -i "s|^$k=.*|$k=$v|" .env; else echo "$k=$v" >> .env; fi
}
setenv APP_URL "$URL"
setenv DB_HOST "$DB_HOST"
setenv DB_PORT "$DB_PORT"
setenv DB_DATABASE "$DB_NAME"
setenv DB_USERNAME "$DB_USER"
setenv DB_PASSWORD "\"$DB_PASS\""
if [ "$MODE" = "produksi" ]; then
  setenv APP_ENV production
  setenv APP_DEBUG false
  setenv LOG_LEVEL warning
  setenv PERSONA_DEMO_LOGIN false
  sed -i '/^PERSONA_DEMO_TODAY=/d' .env
else
  setenv APP_ENV local
  setenv APP_DEBUG false
  setenv PERSONA_DEMO_LOGIN true
fi
php artisan key:generate --force

# 5. Database
langkah "Memeriksa koneksi database"
php artisan db:show >/dev/null 2>&1 || gagal "Tidak bisa terhubung ke database '$DB_NAME'. Periksa nama, pengguna, dan kata sandi."

langkah "Membuat tabel dan data awal"
if [ "$MODE" = "demo" ]; then
  php artisan migrate:fresh --seed --force
else
  php artisan migrate --force
  PERSONA_TANPA_ADMIN=1 php artisan db:seed --force
  php artisan persona:produksi --jalankan --force --admin-email="$ADMIN_EMAIL" --grup="$GRUP" | tee storage/logs/pemasangan-admin.txt
fi

# 6. Penyelesaian
langkah "Menautkan penyimpanan dan mengoptimalkan"
php artisan storage:link 2>/dev/null || true
mkdir -p storage/app/import
chmod -R ug+rwX storage bootstrap/cache
php artisan optimize:clear >/dev/null
if [ "$MODE" = "produksi" ]; then php artisan optimize; fi

langkah "Selesai"
echo "Alamat     : $URL"
if [ "$MODE" = "demo" ]; then
  echo "Akun demo  : lihat halaman depan, atau mis. hr@persona.test (sandi: password)"
else
  echo "Admin      : $ADMIN_EMAIL (kata sandi tercetak di atas, juga di storage/logs/pemasangan-admin.txt)"
  echo "Penting    : ganti kata sandi admin, lalu hapus storage/logs/pemasangan-admin.txt"
  echo "Berikutnya : Organisasi > Tambah PT, lalu Impor Data per PT (lihat PANDUAN-PRODUKSI.md)"
fi
cat <<'CRON'

Tambahkan cron job (cPanel > Cron Jobs, setiap menit):
  * * * * * cd /path/ke/igu-persona && php artisan schedule:run >> /dev/null 2>&1
Arahkan document root domain ke folder public/ aplikasi ini.
CRON
