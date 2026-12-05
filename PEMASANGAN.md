# Pemasangan PERSONA (igu-persona)

Satu perintah memasang PERSONA di server Linux atau cPanel: `scripts/pasang.sh`.
Skrip ini memeriksa prasyarat, memasang dependensi, mengisi `.env`, membuat tabel, lalu mengisi data awal.

## Prasyarat server
- PHP 8.3 atau lebih baru dengan ekstensi `pdo_mysql`, `mbstring`, `gd`, `zip`, `intl`, `fileinfo`, `openssl`
- Composer 2
- MySQL 8 / MariaDB 10.6+, dengan satu database kosong dan penggunanya
- Akses Terminal (cPanel › Terminal, atau SSH)

Node.js tidak diperlukan karena berkas tampilan (`public/build`) sudah disertakan.

## 1. Ambil kode
```bash
cd ~
git clone https://github.com/jayamartha/igu-persona.git
cd igu-persona
```

## 2a. Pasang sebagai DEMO (data contoh Grup Arunika)
```bash
bash scripts/pasang.sh --mode=demo \
  --url=https://demo.domain-anda.id \
  --db-name=NAMA_DB --db-user=PENGGUNA_DB --db-pass='SANDI_DB'
```
Hasilnya 3 PT fiktif beserta akun demo per kelompok pengguna, semuanya dengan sandi `password`. Daftarnya tampil di halaman depan.

## 2b. Pasang untuk PRODUKSI (data asli, tanpa data contoh)
```bash
bash scripts/pasang.sh --mode=produksi \
  --url=https://hr.perusahaan-anda.co.id \
  --db-name=NAMA_DB --db-user=PENGGUNA_DB --db-pass='SANDI_DB' \
  --admin-email=hrd@perusahaan-anda.co.id --grup="Nama Grup Anda"
```
- Kata sandi admin pertama tercetak di layar dan disimpan di `storage/logs/pemasangan-admin.txt`. Catat, ganti setelah masuk, lalu **hapus berkas itu**.
- Mode ini menulis `APP_ENV=production`, `APP_DEBUG=false`, dan mematikan tombol akun demo.

Opsi yang tidak diberikan akan ditanyakan saat skrip berjalan. Tambahkan `-y` untuk menimpa `.env` yang sudah ada tanpa bertanya.
Opsi lain: `--db-host=` (bawaan `127.0.0.1`), `--db-port=` (bawaan `3306`).

## 3. Atur domain dan cron
1. Arahkan **document root** domain/subdomain ke folder `igu-persona/public`.
2. Tambahkan cron job yang berjalan setiap menit (cPanel › Cron Jobs):
   ```
   * * * * * cd /home/AKUN/igu-persona && php artisan schedule:run >> /dev/null 2>&1
   ```
3. Aktifkan HTTPS (cPanel › SSL/TLS Status › AutoSSL). Absen GPS di ponsel hanya berjalan lewat HTTPS.

## 4. Setelah produksi terpasang
1. Masuk dengan akun admin, lalu ganti kata sandinya.
2. **Organisasi › Tambah PT**: kode, awalan nomor, kode kontrak, UMK, dan tarif JKK setiap PT.
3. Tambahkan lokasi kerja (koordinat dan radius geofence) serta departemen setiap PT.
4. **Impor Data**: unggah data karyawan per PT, atau tambah satu per satu di **Personel › Tambah**.
5. **Pengaturan › Pengguna**: buat akun HR, kepala departemen, finance, dan karyawan.
6. Bersama finance, verifikasi parameter BPJS dan PPh 21.

Menu **Peran & Tugas** di dalam aplikasi menjelaskan tugas dan panduan setiap kelompok pengguna.

## Memperbarui ke versi terbaru
```bash
cd ~/igu-persona
php artisan down
git pull
composer install --no-dev --optimize-autoloader --no-interaction
php artisan migrate --force
php artisan optimize
php artisan up
```
Selalu backup database dan folder `storage/app` sebelum memperbarui.

## Mengubah demo menjadi produksi
Server demo yang ingin dipakai sungguhan tidak perlu dipasang ulang. Ikuti [PANDUAN-PRODUKSI.md](PANDUAN-PRODUKSI.md) (`php artisan persona:produksi`).
