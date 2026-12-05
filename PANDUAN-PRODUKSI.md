# Transisi PERSONA ke mode produksi

Perintah `php artisan persona:produksi` membersihkan data contoh dan latihan, lalu menyiapkan akun admin asli.

## Yang dipertahankan
- Personel asli (hasil impor atau input) beserta kontrak, dokumen, dan berkasnya
- PT yang bukan data contoh beserta departemen, lokasi & geofence-nya
- Shift, jenis cuti, komponen gaji, hari libur, peraturan, template surat
- Riwayat impor

## Yang dibersihkan (per kelompok)
| Kelompok | Isi |
|---|---|
| kehadiran | jadwal & kehadiran contoh, pengajuan cuti/lembur/koreksi/tugas luar; saldo cuti terpakai di-nol-kan |
| payroll | periode payroll & slip, komponen gaji contoh, reimbursement, penugasan & pembayaran DW contoh, tarif harian contoh; estimasi kompensasi PKWT dikosongkan |
| pelatihan | kegiatan pelatihan contoh beserta peserta & materinya |
| administrasi | pengumuman, surat, aset, checklist, pengajuan persetujuan |
| kontrak | kontrak, adendum, dan dokumen contoh; kontrak asli yang ditandai "diperpanjang" oleh demo dipulihkan |
| karyawan | karyawan fiktif, penempatan contoh, PT & vendor contoh (Grup Arunika) beserta departemen, jabatan, dan lokasinya |
| log | jejak audit, notifikasi, pengingat & temuan (dibuat ulang dari data asli), sesi login |
| akun | akun demo @persona.test dinonaktifkan dan kata sandinya diacak; akun admin baru dibuat |

## Langkah
1. **Backup**: ekspor database (phpMyAdmin) dan unduh folder `storage/app`.
2. Buka Terminal cPanel, masuk ke folder aplikasi, lalu lihat pratinjau:
   ```
   php artisan persona:produksi
   ```
3. Jalankan (akan diminta mengetik `PRODUKSI`):
   ```
   php artisan persona:produksi --jalankan --admin-email=hrd@perusahaan-anda.co.id --admin-nama="Administrator" --grup="Nama Grup Anda"
   ```
   Catat kata sandi admin yang ditampilkan. Akun admin dibuat di tingkat grup (melihat semua PT).
   `--grup` mengganti nama grup yang tampil di aplikasi; tanpa opsi ini nama demo diganti menjadi "Grup Usaha".
   Bila ada kelompok yang ingin dipertahankan (mis. pengumuman sudah asli):
   `--kecuali=administrasi` (pisahkan dengan koma untuk beberapa kelompok).
4. Ubah `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `PERSONA_DEMO_LOGIN=false`, hapus baris `PERSONA_DEMO_TODAY`, isi `MAIL_*` bila perlu. Lalu `php artisan optimize:clear`.
5. Masuk dengan akun admin baru, ganti kata sandi, buat akun HR/pimpinan/karyawan di **Pengaturan › Pengguna**.
6. Tambahkan setiap PT di **Organisasi › Tambah PT / unit usaha** (kode, awalan nomor, kode kontrak, UMK, tarif JKK), lalu lokasi kerja & geofence serta departemennya.
7. Impor data karyawan per PT dari menu **Impor Data** (pilih PT tujuan), atau tambah satu per satu di **Personel › Tambah**.
8. Lengkapi data asli: saldo cuti awal, komponen gaji per karyawan, jadwal shift. Parameter BPJS/PPh 21 TER diverifikasi bersama finance.
