# PERSONA · Sistem HR untuk Grup Usaha Multi-Perusahaan

Aplikasi HRIS (Laravel 13 + MySQL) untuk grup usaha dengan beberapa perusahaan (PT) dan banyak lokasi kerja: data personel, kontrak kerja PKWT/PKWTT/Harian, arsip dokumen bertanda hash, daily worker, kehadiran, payroll, administrasi HR, kepatuhan & peraturan, serta aplikasi karyawan di ponsel (PWA). Pola fitur mengikuti aplikasi HRIS populer di Indonesia dengan identitas PERSONA sendiri.

Powered by rucisoft.id

---

## 1. Kebutuhan

- PHP 8.3 atau lebih baru dengan ekstensi `pdo_mysql`, `mbstring`, `zip`, `gd`, `fileinfo`, `openssl`
- Composer 2
- MySQL 8 (atau MariaDB 10.6+)
- Node.js 20+ (hanya bila ingin mengubah tampilan; aset hasil build sudah ada di `public/build`)

## 2. Instalasi cepat

> Untuk server Linux/cPanel, cukup satu perintah: `bash scripts/pasang.sh --mode=demo` atau `--mode=produksi`. Rinciannya di [PEMASANGAN.md](PEMASANGAN.md).

```bash
unzip persona.zip && cd persona
composer install
cp .env.example .env
php artisan key:generate
```

Buat database dan atur `.env`:

```sql
CREATE DATABASE persona CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'persona'@'localhost' IDENTIFIED BY 'persona';
GRANT ALL ON persona.* TO 'persona'@'localhost';
```

```env
DB_CONNECTION=mysql
DB_DATABASE=persona
DB_USERNAME=persona
DB_PASSWORD=persona
PERSONA_DEMO_TODAY=2026-11-25
```

Lalu jalankan:

```bash
php artisan migrate:fresh --seed
php artisan serve
```

Buka http://127.0.0.1:8000. Di lingkungan non-produksi, seed membuat data demo fiktif **Grup Arunika** (±30 detik): tiga PT ritel (PT Arunika Mode Indonesia – department store & fashion, PT Arunika Aktif Sportindo – ritel olahraga, PT Arunika Boga Kafe – kafe & restoran) ditambah satu vendor keamanan, 14 lokasi kerja dengan geofence (kantor, pusat distribusi, dapur pusat, gerai di Jakarta, Bandung, Surabaya, dan Yogyakarta), dan ±170 orang fiktif. Semua nama perusahaan, gerai, dan orang adalah fiktif.

## 3. Akun demo

Semua akun memakai kata sandi **`password`**.

| Email | Tingkat | Peran |
|---|---|---|
| hr@persona.test | Grup (semua PT, bisa pilih PT di atas layar) | HR grup |
| direksi@persona.test | Grup | Direksi / pemilik |
| finance@persona.test | Grup | Finance grup |
| legal@persona.test | Grup | Legal / Compliance |
| admin@persona.test | Grup | Administrator sistem |
| hr.mode@persona.test, hr.aktif@persona.test, hr.kafe@persona.test | Satu PT | HR unit (hanya melihat PT-nya) |
| hod.mode@, hod.gudang.mode@, hod.aktif@, hod.kafe@persona.test | Satu PT | Kepala departemen |
| finance.kafe@persona.test | Satu PT | Finance unit |
| staf.mode@, staf.aktif@, staf.kafe@persona.test | Satu PT | Karyawan, aplikasi ponsel `/saya` |
| harian.mode@persona.test | Satu PT | Pekerja harian, aplikasi ponsel `/saya` |

### Multi-perusahaan

- PT ditambahkan di **Organisasi › Tambah PT / unit usaha**: kode, awalan nomor personel, kode nomor kontrak, kota, UMK, tarif JKK, NPWP, nomor BPJS. Penyedia tenaga/vendor dapat ditautkan ke PT yang dilayani.
- Departemen, jabatan, dan lokasi kerja (titik GPS + radius geofence) dimiliki per PT. Absen GPS diperiksa terhadap lokasi PT karyawan tersebut.
- Akun dengan PT kosong berada di tingkat grup dan dapat memilih PT; akun yang terikat PT hanya melihat data PT itu (plus vendor yang melayaninya).
- Shift, jenis cuti, hari libur, komponen gaji, dan tarif BPJS nasional berlaku untuk semua PT. Tarif JKK dan UMK diatur per PT.

## 4. Aplikasi karyawan di ponsel

Masuk dengan akun karyawan (mis. staf.mode@persona.test) dari browser ponsel, lalu pilih **Tambahkan ke Layar Utama**. Fitur: absen masuk/pulang dengan GPS dan geofence, jadwal shift, slip gaji, pengajuan cuti/lembur/koreksi/reimbursement, status persetujuan, dokumen pribadi, pengumuman, dan profil. Untuk daily worker: menerima penugasan dan melihat rekap hari kerja.

Catatan: GPS di browser hanya aktif melalui HTTPS (atau `localhost`). Untuk uji di ponsel, pasang di server dengan sertifikat SSL.

## 5. Bantuan di setiap layar

Tombol **Bantuan** (ikon tanda tanya) di kanan atas membuka panel penjelasan layar yang sedang dibuka: fungsi, isi layar, langkah memasukkan data, dan tips. Di aplikasi ponsel tersedia tombol **?** di samping Keluar. Teks bantuan dapat diubah di `config/persona_help.php`.

## 6. Modul

- **Personel**: profil, NIK/rekening/NPWP terenkripsi (hanya HR/Finance yang dapat membukanya, dan setiap pembukaan tercatat di audit), riwayat penempatan, kelengkapan data.
- **Kontrak kerja**: PKWT/PKWTT/Harian/Magang/Vendor, rangkaian perpanjangan, addendum, persetujuan bertahap, status dokumen & bukti, lokasi arsip fisik, estimasi kompensasi akhir PKWT.
- **Dokumen**: penyimpanan privat, versi tidak dapat ditimpa, hash SHA-256, verifikasi integritas, legal hold, log unduh.
- **Daily worker**: kebutuhan tenaga, penugasan & verifikasi hadir, hitungan hari kerja unik per bulan (DW 05 batas 21 hari), upah & pembayaran.
- **Kehadiran**: shift (termasuk lintas tengah malam), jadwal, kehadiran langsung, rekap, cuti, lembur, koreksi.
- **Payroll**: komponen gaji, prorata, lembur (1/173), BPJS, PPh 21 TER, THR, slip, file transfer bank, persetujuan HR → Finance → Pemilik.
- **Administrasi HR**: pengumuman, aset karyawan, surat HR dengan penomoran otomatis, onboarding/offboarding, reimbursement.
- **Kepatuhan & peraturan**: temuan otomatis PAT 01–06 dan DW 05, pengingat H-90/60/30/14/7/H+0 tanpa duplikat, daftar peraturan dan aturan aplikasi berversi.
- **Laporan**: 11 laporan siap ekspor CSV (Excel).

## 7. Tugas terjadwal

Tambahkan cron di server:

```
* * * * * cd /path/persona && php artisan schedule:run >> /dev/null 2>&1
```

Perintah yang tersedia:

```bash
php artisan persona:compliance   # 06.00 WIB setiap hari
php artisan persona:reminders    # 06.15 WIB setiap hari
php artisan persona:import "<Kontrak Karyawan.xlsx>" "<Daily Worker.xlsx>" --pkwt-pdf="<zip PKWT>" --dw-pdf="<zip DW>"
```

Impor juga dapat dilakukan dari aplikasi lewat menu **Impor Data** (HR/Admin): pilih PT tujuan, unggah Excel dan ZIP PDF, lalu tinjau hasil per baris. Impor bersifat idempoten: berkas yang sama (hash identik) tidak diproses dua kali.

## 8. Tentang data

- **Data demo seluruhnya fiktif**: perusahaan, gerai, nama, NIK, rekening, dan alamat dibuat acak. Strukturnya meniru pola grup ritel gaya hidup (department store, ritel olahraga, kafe) dengan mayoritas staf toko berstatus kontrak. Semua rekaman bertanda `source = contoh`, perusahaan contoh bertanda "DATA CONTOH" di catatannya, dan PDF contoh berstempel **DOKUMEN CONTOH**.
- **Nilai gaji, UMK, dan tarif JKK di demo adalah contoh.** Tarif BPJS, batas upah, PTKP, dan tabel TER PPh 21 disimpan di `config/persona_payroll.php` dan wajib diverifikasi HR/Finance sebelum dipakai untuk produksi.
- `PERSONA_DEMO_TODAY=2026-11-25` membuat tanggal hari ini di aplikasi tetap, agar data contoh (sisa hari kontrak, kehadiran hari ini) konsisten. Kosongkan untuk memakai tanggal sistem saat produksi.
- Data karyawan sungguhan diimpor dari menu **Impor Data** atau `php artisan persona:import`, ke PT yang dipilih.

## 9. Produksi

- Dari instalasi demo: jalankan `php artisan persona:produksi` (lihat `PANDUAN-PRODUKSI.md`). Seluruh data contoh, termasuk PT fiktif beserta departemen dan lokasinya, dihapus; akun admin asli dibuat di tingkat grup.
- Instalasi baru langsung produksi: set `APP_ENV=production`, lalu `php artisan migrate --seed`. Hanya data referensi yang dibuat, lalu satu akun admin@persona.local dengan kata sandi acak yang ditampilkan di terminal.
- Set `APP_ENV=production`, `APP_DEBUG=false`, `PERSONA_DEMO_LOGIN=false`, dan kosongkan `PERSONA_DEMO_TODAY`.
- Tambahkan PT di **Organisasi**, lalu buat pengguna di **Pengaturan › Pengguna** (kosongkan PT untuk akun tingkat grup).
- Cadangkan `storage/app/private` (berkas kontrak) dan database secara berkala.
