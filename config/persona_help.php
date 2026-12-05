<?php

/*
| Bantuan per layar (tombol "?" di kanan atas). Kunci = nama rute; '*' = awalan.
| t = judul, d = fungsi layar, isi = arti bagian layar, langkah = cara memasukkan data, tips = catatan.
*/
return [
    'beranda' => [
        't' => 'Beranda',
        'd' => 'Ringkasan kondisi hari ini sesuai peran Anda: jumlah personel, kontrak yang akan berakhir, persetujuan yang menunggu, temuan kepatuhan, dan kehadiran.',
        'isi' => [
            'Kartu angka di atas: total personel per kategori, kontrak berakhir ≤ 90 hari, kontrak yang sudah lewat tanggal akhir, pengajuan yang menunggu Anda, dan temuan terbuka.',
            'Grafik "Kontrak berakhir per bulan": jumlah kontrak yang berakhir di tiap bulan selama 12 bulan ke depan. Batang merah = bulan berjalan.',
            'Kehadiran hari ini: tepat waktu, terlambat, cuti/izin, dan belum absen, ditambah jumlah daily worker yang bertugas.',
            'Kontrak perlu tindakan: daftar kontrak dengan sisa hari dan tindakan berikutnya. Klik nama untuk membuka kontraknya.',
            'Daily worker mendekati 21 hari: batang oranye = hari kerja aktual bulan ini, abu-abu = jadwal yang sudah direncanakan.',
            'Pengumuman: pengumuman aktif yang juga tampil di ponsel karyawan.',
        ],
        'tips' => ['Setiap kartu dan daftar dapat diklik untuk membuka rincian.', 'Kepala departemen hanya melihat angka departemennya sendiri.'],
    ],
    'panduan' => [
        't' => 'Panduan',
        'd' => 'Satu tempat untuk belajar memakai PERSONA: panduan setiap layar, urutan persiapan data awal, dan daftar periksa sebelum setiap payroll.',
        'isi' => [
            'Tab "Panduan penggunaan": konsep, peran pengguna, dan penjelasan setiap menu lengkap dengan tangkapan layar.',
            'Tab "Persiapan data awal": 8 langkah sebelum PERSONA dipakai sungguhan. Lencana hijau = sudah beres, kuning = masih ada yang perlu dilengkapi (dihitung langsung dari data).',
            'Tab "Persiapan payroll": daftar periksa untuk periode payroll berikutnya beserta tanggal cut-off-nya.',
        ],
        'tips' => ['Klik "Buka layar" pada setiap langkah untuk langsung menuju layar yang dimaksud.', 'Pemeriksaan otomatis hanya tampil untuk HR, Admin, dan Finance.'],
    ],
    'notifikasi' => [
        't' => 'Notifikasi',
        'd' => 'Daftar pengingat dan pemberitahuan untuk Anda: kontrak yang akan berakhir (H-90, 60, 30, 14, 7, H+0), tugas temuan, dan persetujuan.',
        'isi' => ['Setiap pengingat hanya dikirim satu kali per tahap; pengiriman ganda dicegah dan tercatat di log.', 'Klik baris untuk membuka kontrak atau temuan terkait.'],
    ],
    'personel.index' => [
        't' => 'Direktori Personel',
        'd' => 'Daftar semua orang yang bekerja di PT yang sedang dipilih: staf, daily worker, magang, dan tenaga vendor. Satu personel bisa memiliki beberapa periode hubungan kerja.',
        'isi' => [
            'Filter di atas tabel: cari nama/nomor/jabatan, departemen, kategori (PKWT, PKWTT, Harian, Magang, Vendor, Belum ditetapkan), dan status.',
            'Kolom kelengkapan menunjukkan persentase data wajib yang sudah terisi.',
            'Kategori "Belum ditetapkan" berarti naskah kontraknya belum ada atau belum diverifikasi HR.',
        ],
        'langkah' => [
            'Klik "Tambah personel".',
            'Isi nama sesuai identitas, kategori, status, dan pemberi kerja (wajib). Lengkapi departemen, jabatan, atasan, lokasi kerja, dan status PTKP.',
            'NIK, nomor rekening, dan NPWP boleh diisi belakangan; ketiganya disimpan terenkripsi.',
            'Klik "Simpan". Nomor personel dibuat otomatis dari awalan PT (mis. AHB-P… untuk staf, AHB-D… untuk daily worker).',
            'Lanjutkan dengan membuat kontrak dari halaman profil personel.',
        ],
        'tips' => ['Tombol "Unduh" mengekspor daftar yang sedang difilter ke CSV (Excel).', 'Kepala departemen hanya melihat personel departemennya.'],
    ],
    'personel.show' => [
        't' => 'Profil personel',
        'd' => 'Semua informasi satu personel dalam tab: data pribadi, hubungan kerja, kontrak, dokumen, kehadiran, payroll, aset, surat, dan riwayat perubahan.',
        'isi' => [
            'Info pribadi: identitas dan kontak. NIK/rekening/NPWP tampil tersamar; tautan "tampilkan (tercatat)" (hanya HR/Finance) membukanya dan tercatat di audit.',
            'Hubungan kerja: periode kerja, departemen, jabatan, atasan, dan riwayat mutasi/promosi.',
            'Kontrak: seluruh rangkaian kontrak, dari yang terbaru.',
            'Dokumen: KTP, ijazah, sertifikat, dan naskah kontrak beserta versinya.',
            'Kehadiran & cuti (staf) atau Penugasan & hari kerja (daily worker).',
            'Payroll & hak: komponen gaji dan slip (hanya HR, Finance, Pemilik).',
        ],
        'langkah' => [
            'Mutasi/promosi: tab Hubungan kerja → "+ Mutasi / promosi" → isi departemen, jabatan, tanggal efektif, jenis perubahan → Simpan. Riwayat lama tetap tersimpan.',
            'Kontrak baru: tab Kontrak → "+ Kontrak baru". Untuk perpanjangan, buka kontrak lamanya lalu klik "Perpanjang".',
            'Unggah dokumen: tab Dokumen → pilih kategori, judul, klasifikasi, berkas → Unggah.',
            'Ubah data: tombol "Ubah data" di kanan atas.',
            'Pas foto: klik "Unggah pas foto" di bawah foto/inisial, lalu pilih foto (boleh langsung dari kamera ponsel). Foto otomatis dikompres menjadi JPG di bawah 200 KB sebelum diunggah, disimpan sebagai dokumen "Pas foto", dan ikut dihitung dalam kelengkapan data.',
        ],
    ],
    'personel.create' => [
        't' => 'Tambah personel',
        'd' => 'Formulir untuk mendaftarkan personel baru. Isi hanya data yang diperlukan.',
        'langkah' => [
            'Isi kolom bertanda * (nama, kategori, status, pemberi kerja).',
            'Pilih departemen dan jabatan agar personel tampil di bagan organisasi dan jadwal.',
            'Untuk daily worker pilih kategori Harian dan isi ketersediaan.',
            'Status PTKP dipakai untuk menghitung PPh 21 di payroll.',
            'Klik Simpan, lalu buat kontraknya dari halaman profil.',
        ],
        'tips' => ['Kolom NIK, rekening, dan NPWP yang dikosongkan saat mengubah data tidak akan menghapus nilai lama.'],
    ],
    'personel.edit' => ['ref' => 'personel.create', 't' => 'Ubah data personel'],
    'organisasi' => [
        't' => 'Organisasi',
        'd' => 'Struktur grup usaha: PT/unit usaha pemberi kerja, lokasi kerja (beserta titik GPS dan radius geofence), departemen, jabatan, kepala departemen, dan jumlah personel.',
        'isi' => ['PT / unit usaha: badan hukum yang menandatangani kontrak, lengkap dengan awalan nomor, kode kontrak, tarif JKK, dan UMK masing-masing. Penyedia tenaga dapat ditautkan ke PT yang dilayani.', 'Lokasi: koordinat dan radius yang dipakai untuk memeriksa absen GPS.', 'Departemen: kepala, jumlah personel per kategori, dan daftar jabatan.'],
        'langkah' => [
            'Pada kartu Lokasi & geofence absensi, klik "Ubah lokasi & geofence" (atau "+ Tambah lokasi kerja").',
            'Isi titik: tempel koordinat dari Google Maps (klik kanan titik hotel → klik angka koordinat), atau berdiri di lokasi lalu tekan "Pakai lokasi saya sekarang".',
            'Atur radius dalam meter (umumnya 100–200 m), lalu klik Simpan. Absen berikutnya langsung memakai pengaturan baru.',
            'Absen di luar radius tetap tercatat dan ditandai jaraknya untuk ditinjau. Karyawan yang bekerja di luar kantor memakai Izin tugas luar.',
        ],
    ],
    'dokumen.index' => [
        't' => 'Dokumen Personel',
        'd' => 'Pusat berkas: identitas, ijazah, sertifikat, surat, dan naskah kontrak setiap personel, serta daftar personel yang dokumen wajibnya belum lengkap.',
        'isi' => [
            'Daftar "Belum lengkap" menunjukkan dokumen wajib yang belum diunggah per personel.',
            'Setiap berkas mencatat versi, ukuran, pengunggah, dan sidik jari SHA-256.',
            'Klasifikasi (umum, internal, terbatas, rahasia) menentukan siapa yang boleh membuka berkas.',
        ],
        'langkah' => [
            'Pilih personel, kategori dokumen, judul, dan klasifikasi.',
            'Pilih berkas PDF, JPG, PNG, atau DOCX (maks. 20 MB) lalu klik Unggah.',
            'Untuk mengganti berkas, gunakan "Versi baru". Versi lama tetap tersimpan dan bisa dibandingkan.',
        ],
        'tips' => ['Berkas yang isinya tidak sesuai ekstensinya (mis. bukan PDF asli) ditolak.', 'Setiap pembukaan dan unduhan tercatat di log audit.'],
    ],
    'kontrak.index' => [
        't' => 'Arsip Kontrak Kerja',
        'd' => 'Semua kontrak PKWT, PKWTT, harian, magang, dan vendor. Status dokumen dan status hubungan kerja ditampilkan terpisah: arsip yang belum lengkap tidak berarti hubungan kerjanya tidak ada.',
        'isi' => [
            'Filter: cari, jenis, departemen, status dokumen, status bukti (tanpa scan), pencatatan, dan rentang tanggal akhir.',
            'Kolom Sisa: hari menuju tanggal akhir. Merah = sudah lewat, kuning = ≤ 30 hari.',
            'Badge "Tanpa scan" berarti naskah bertanda tangan belum diunggah (aturan PAT 03).',
        ],
        'langkah' => [
            'Klik "Kontrak baru".',
            'Pilih personel, pemberi kerja, jenis kontrak, jabatan, dan tanggal mulai/selesai.',
            'Nomor kontrak boleh dikosongkan; sistem membuat nomor otomatis berformat No/KK/kode kontrak PT/bulan romawi/tahun.',
            'Simpan sebagai draf, lalu klik "Ajukan persetujuan" di halaman kontrak.',
        ],
        'tips' => ['PKWT dengan klausul masa percobaan akan ditolak saat disimpan (PAT 02).', 'Rangkaian PKWT lebih dari 5 tahun memunculkan peringatan (PAT 01).'],
    ],
    'kontrak.create' => [
        't' => 'Kontrak baru / perpanjangan',
        'd' => 'Formulir pembuatan kontrak. Jika dibuka dari tombol "Perpanjang", kontrak lama otomatis tertaut sebagai induk rangkaian.',
        'langkah' => [
            'Pilih personel dan pemberi kerja, lalu jenis kontrak.',
            'Isi jabatan, departemen, tanggal mulai, dan tanggal selesai. PKWTT tidak memakai tanggal selesai.',
            'Untuk PKWT berbasis selesainya pekerjaan, isi "Dasar selesainya pekerjaan".',
            'Untuk perjanjian harian, isi upah harian minimum/maksimum.',
            'Isi "Alasan / catatan perubahan" bila kontrak ini mengganti atau memperpanjang kontrak lain.',
            'Klik Simpan. Kontrak tersimpan sebagai draf; ajukan persetujuan dari halaman kontrak.',
        ],
        'tips' => ['Validasi otomatis: PAT 01 (batas 5 tahun PKWT), PAT 02 (tanpa masa percobaan untuk PKWT), PAT 05 (PKWTT tanpa tanggal akhir).'],
    ],
    'kontrak.show' => [
        't' => 'Detail kontrak',
        'd' => 'Semua hal tentang satu kontrak: ringkasan, berkas, addendum, persetujuan, pengingat, kewajiban (kompensasi/THR), dan riwayat perubahan.',
        'isi' => [
            'Kartu atas: periode, sisa hari, status dokumen, status bukti, dan status hubungan kerja.',
            'Ringkasan: isi kontrak, rangkaian kontrak personel, akumulasi masa PKWT, dan lokasi arsip fisik.',
            'Berkas: setiap versi dengan hash SHA-256, tombol pratinjau, unduh, dan verifikasi integritas.',
            'Persetujuan: langkah HOD → Legal → pejabat berwenang beserta catatan setiap penyetuju.',
            'Pengingat: jadwal H-90 sampai H+0 dan status pengirimannya.',
        ],
        'langkah' => [
            'Unggah naskah bertanda tangan: tab Berkas → kategori "Naskah bertanda tangan" → pilih PDF → Unggah.',
            'Ubah status dokumen: panel "Ubah status" di kanan → Simpan (pembatalan wajib disertai alasan).',
            'Tambah addendum: tab Addendum → isi nomor, tanggal efektif, pasal yang diubah → "Tambah addendum".',
            'Perpanjang: tombol "Perpanjang" membuat kontrak baru yang tertaut ke kontrak ini.',
            'Kontrak sudah berakhir: isi catatan lalu klik "Catat tindak lanjut akhir" agar temuan PAT 06 tertutup.',
            'Mengganti berkas yang salah: "+ Versi koreksi" pada berkas → pilih PDF → "Simpan versi baru". Versi lama tetap ada.',
        ],
        'tips' => ['Legal hold mencegah berkas dihapus selama ada sengketa/pemeriksaan.', 'Label QR arsip hanya berisi ID arsip, tanpa data pribadi.'],
    ],
    'dw.index' => [
        't' => 'Daily Worker',
        'd' => 'Daftar tenaga harian beserta perjanjian aktifnya, ketersediaan, dan hari kerja bulan ini. Ketersediaan dalam daftar tidak berarti sedang ditugaskan.',
        'isi' => ['Tab di atas: Daftar tenaga, Kebutuhan tenaga, Penugasan & kehadiran, Hari kerja per bulan, Upah & pembayaran.', 'Kolom hari kerja berwarna kuning bila 18–20 hari dan merah bila ≥ 21 hari.'],
        'langkah' => ['Klik "Registrasi daily worker" untuk mendaftarkan tenaga harian baru (kategori Harian).', 'Buka profilnya → tab Kontrak → "+ Kontrak baru" dengan jenis Harian untuk membuat perjanjian kerja harian.'],
    ],
    'dw.kebutuhan' => [
        't' => 'Kebutuhan tenaga event',
        'd' => 'Kepala departemen mengajukan kebutuhan tenaga harian untuk event atau operasional, HR memilih orangnya, Finance menyetujui anggarannya.',
        'langkah' => ['Isi departemen, nama event, tanggal kerja, shift, peran (mis. Waiter), dan jumlah orang.', 'Klik Ajukan. Pengajuan masuk ke menu Persetujuan.', 'Setelah disetujui, HR membuat penugasan di tab Penugasan & kehadiran.'],
    ],
    'dw.penugasan' => [
        't' => 'Penugasan & verifikasi kehadiran',
        'd' => 'Membuat penugasan harian dan mencatat kehadirannya. Sebelum disimpan, sistem memeriksa perjanjian yang berlaku, bentrok jadwal, dan proyeksi 21 hari.',
        'langkah' => [
            'Pilih personel, departemen, tanggal kerja, shift, peran, dan nama event → "Tugaskan".',
            'Jika personel tidak punya perjanjian aktif di tanggal itu, atau proyeksi hari kerjanya mencapai 21, sistem menampilkan peringatan.',
            'Setelah hari kerja selesai, supervisor/HOD klik "Hadir" atau "Tidak" pada baris penugasan.',
        ],
        'tips' => ['Daily worker juga dapat menerima penugasan dari ponselnya.', 'Dua penugasan di tanggal yang sama tetap dihitung satu hari kerja.'],
    ],
    'dw.hari' => [
        't' => 'Hari kerja per bulan',
        'd' => 'Jumlah tanggal unik setiap daily worker benar-benar hadir per bulan kalender, di satu pemberi kerja, lintas departemen dan event.',
        'isi' => [
            'Angka besar = hari kerja aktual. Angka kecil "+n" = jadwal yang sudah direncanakan (proyeksi), dipisahkan dari aktual.',
            'Kuning = 18–20 hari (mendekati batas), merah = ≥ 21 hari.',
            'Kolom "Rangkaian ≥21": jumlah bulan berturut-turut dengan ≥ 21 hari. Tiga bulan berturut-turut menimbulkan temuan DW 05.',
        ],
        'tips' => ['DW 05: daily worker yang bekerja ≥ 21 hari selama 3 bulan berturut-turut berpotensi menjadi PKWTT demi hukum (PP 35/2021 Pasal 10). Akibat ini tidak menunggu persetujuan di aplikasi.'],
    ],
    'dw.pembayaran' => [
        't' => 'Upah & pembayaran daily worker',
        'd' => 'Tarif harian per periode dan pembayaran upah berdasarkan penugasan yang sudah diverifikasi hadir.',
        'langkah' => ['Pilih personel dan metode pembayaran; sistem mengumpulkan penugasan hadir yang belum dibayar.', 'Klik "Ajukan". Setelah disetujui, Finance klik "Bayar".'],
        'tips' => ['Satu penugasan hanya bisa masuk satu pembayaran.', 'Perubahan tarif tidak mengubah nilai penugasan lama.'],
    ],
    'kehadiran.live' => [
        't' => 'Kehadiran hari ini',
        'd' => 'Siapa yang sudah masuk, terlambat, cuti, atau belum absen hari ini, lengkap dengan jam, metode absen, dan jarak dari lokasi kerja.',
        'isi' => ['Badge "di luar area" berarti absen GPS dilakukan di luar radius geofence lokasi kerja; tetap tercatat untuk ditinjau atasan.', 'Metode: ponsel (GPS), mesin absensi, atau manual.'],
    ],
    'kehadiran.jadwal' => [
        't' => 'Jadwal shift',
        'd' => 'Jadwal mingguan setiap karyawan. Shift malam yang melewati tengah malam dicatat ke tanggal mulai shift.',
        'langkah' => [
            'Pada formulir "Atur jadwal", pilih satu atau beberapa karyawan (tahan Ctrl/Cmd untuk memilih banyak).',
            'Pilih shift (Pagi 07–15, Siang 15–23, Malam 23–07, Office 08–17, Event 10–22, atau Libur) dan rentang tanggal.',
            'Centang "Lewati akhir pekan" bila perlu, lalu klik "Simpan jadwal". Jadwal lama di tanggal yang sama diganti.',
        ],
        'tips' => ['Gunakan tombol minggu sebelumnya/berikutnya dan filter departemen untuk melihat jadwal lain.'],
    ],
    'kehadiran.rekap' => [
        't' => 'Rekap kehadiran',
        'd' => 'Rekap bulanan per karyawan: hari terjadwal, hadir, terlambat, sakit, cuti, alpa, dan menit lembur. Data ini dipakai otomatis oleh payroll.',
        'tips' => ['Ganti bulan dengan pilihan periode di atas tabel.', 'Koreksi kehadiran yang disetujui langsung memperbarui rekap.'],
    ],
    'kehadiran.cuti' => [
        't' => 'Cuti, lembur & koreksi',
        'd' => 'Semua pengajuan cuti, lembur, dan koreksi kehadiran dari karyawan beserta statusnya, ditambah saldo cuti.',
        'isi' => ['Karyawan mengajukan dari ponsel (Layanan Mandiri).', 'Persetujuan dilakukan atasan/HR di menu Persetujuan.', 'Koreksi kehadiran menyimpan nilai lama sebagai jejak.'],
    ],
    'payroll.index' => [
        't' => 'Payroll',
        'd' => 'Daftar periode gaji bulanan dan THR beserta statusnya: draf, dihitung, diajukan, disetujui, dibayar.',
        'langkah' => [
            'Pilih periode (bulan), jenis (reguler atau THR), entitas pemberi kerja, dan tanggal bayar → "Buat periode payroll".',
            'Buka periodenya lalu klik "Hitung". Sistem menghitung gaji dari komponen, kehadiran, lembur, BPJS, dan PPh 21 TER.',
            'Periksa hasilnya, lalu klik "Ajukan persetujuan". Persetujuan berjalan HR → Finance → Pemilik.',
            'Setelah disetujui, Finance mengunduh "File transfer bank" lalu klik "Tandai dibayar & rilis slip". Slip langsung tampil di ponsel karyawan.',
        ],
        'tips' => ['Cut-off kehadiran: tanggal 21 bulan lalu sampai 20 bulan berjalan.', 'Nilai gaji di versi demo adalah data contoh. Tarif BPJS dan tabel TER wajib diverifikasi Finance.'],
    ],
    'payroll.show' => [
        't' => 'Rincian payroll',
        'd' => 'Hasil hitung per karyawan: hari hadir, lembur, bruto, BPJS karyawan, PPh 21, potongan lain, neto, dan BPJS perusahaan.',
        'isi' => ['PTKP/TER: status PTKP karyawan dan tarif efektif PPh 21 yang dipakai.', '"Prorata" muncul bila karyawan masuk atau keluar di tengah periode.', 'Klik nama karyawan untuk membuka slip gajinya.'],
        'langkah' => ['"Hitung ulang" boleh selama status masih draf/dihitung.', '"Ajukan persetujuan" → setujui di menu Persetujuan → unduh "File transfer bank" → "Tandai dibayar & rilis slip".'],
    ],
    'payroll.komponen' => [
        't' => 'Komponen gaji',
        'd' => 'Daftar komponen (gaji pokok, tunjangan jabatan, tunjangan hadir, transport, service, potongan) dan nilainya per karyawan, berlaku sejak tanggal efektif.',
        'tips' => ['Perubahan nilai tidak mengubah periode yang sudah dihitung.'],
    ],
    'hak.index' => [
        't' => 'Hak & Administrasi',
        'd' => 'Kewajiban perusahaan kepada karyawan: kompensasi akhir PKWT, THR, BPJS, dan lainnya. Estimasi dihitung sistem, diverifikasi HR, disetujui dan dibayar Finance.',
        'langkah' => ['Periksa estimasi pada baris kewajiban, lalu klik "Verifikasi" (HR), "Setujui", dan "Dibayar" (Finance) secara berurutan.'],
    ],
    'pengumuman.index' => [
        't' => 'Pengumuman',
        'd' => 'Pengumuman internal yang tampil di beranda dan aplikasi ponsel karyawan, untuk semua atau satu departemen.',
        'langkah' => ['Isi judul dan isi pengumuman.', 'Pilih departemen sasaran (kosongkan untuk semua), centang "Sematkan" untuk menaruhnya paling atas, dan isi tanggal berakhir bila perlu.', 'Klik Terbitkan.'],
    ],
    'pelatihan.index' => [
        't' => 'Pelatihan',
        'd' => 'Daftar kegiatan pelatihan karyawan: internal, eksternal, sertifikasi, dan pelatihan wajib (K3/regulasi), lengkap dengan peserta dan berkas materinya.',
        'isi' => [
            'Kartu angka: jumlah kegiatan pada tahun terpilih, kegiatan selesai, jumlah peserta, dan total jam pelatihan (jam × peserta yang hadir/lulus).',
            'Filter: cari judul/penyelenggara/narasumber, kategori, status, dan tahun.',
            'Klik judul kegiatan untuk mengelola peserta, kehadiran, nilai, sertifikat, dan materi.',
        ],
        'langkah' => [
            'Klik "+ Kegiatan pelatihan".',
            'Isi judul, kategori, status, tanggal, jumlah jam, penyelenggara, narasumber, tempat, dan (opsional) departemen sasaran serta biaya.',
            'Klik "Simpan & lanjut tambah peserta" untuk membuka halaman kegiatan.',
        ],
        'tips' => ['Pelatihan yang diikuti otomatis tampil di tab "Pelatihan" pada profil karyawan dan di ponsel karyawan.'],
    ],
    'pelatihan.show' => [
        't' => 'Detail kegiatan pelatihan',
        'd' => 'Peserta beserta kehadiran dan hasilnya, serta berkas materi pelatihan.',
        'isi' => [
            'Tabel peserta: status (terdaftar, hadir, tidak hadir, lulus, tidak lulus), nilai, nomor sertifikat, dan masa berlaku sertifikat.',
            'Materi pelatihan: berkas yang dapat dibuka/diunduh. Materi bertanda "dibagikan" juga dapat diunduh peserta dari ponselnya.',
        ],
        'langkah' => [
            'Tambah peserta: klik "Tambah peserta", pilih nama (tahan Ctrl/⌘ untuk banyak) atau pilih satu departemen untuk mendaftarkan semua karyawan aktifnya → "Tambahkan".',
            'Setelah kegiatan: ubah status tiap peserta, isi nilai dan nomor sertifikat bila ada → "Simpan kehadiran & hasil".',
            'Unggah materi: pilih satu atau beberapa berkas (PDF, PPT, Word, Excel, gambar, MP4, ZIP) → "Unggah materi". Hilangkan centang "Bagikan ke peserta" untuk berkas internal seperti daftar hadir.',
            'Ubah status kegiatan menjadi "Selesai" lewat tombol "Ubah kegiatan".',
        ],
    ],
    'aset.index' => [
        't' => 'Aset karyawan',
        'd' => 'Seragam, kunci, ID card, dan perangkat yang dipinjamkan ke karyawan, beserta riwayat serah terima. Dicek saat offboarding.',
        'langkah' => ['Tambah aset: klik "+ Aset" → isi kode, nama, kategori, dan nomor seri → Simpan.', 'Serah terima: pada baris aset pilih karyawan penerima → OK. Pilih kosong untuk mencatat pengembalian.'],
    ],
    'surat.index' => [
        't' => 'Surat HR',
        'd' => 'Membuat surat dari template (keterangan kerja, pengalaman kerja, dll.) dengan nomor otomatis per jenis dan tahun.',
        'langkah' => ['Pilih template, karyawan, dan keperluan (mis. "Pengajuan KPR").', 'Klik Terbitkan. Nomor surat dibuat otomatis, misalnya 003/SKK/HRD-AHB/XI/2026.', 'Buka surat untuk mencetak atau menyimpannya sebagai PDF.'],
    ],
    'surat.show' => ['ref' => 'surat.index', 't' => 'Surat HR'],
    'checklist.index' => [
        't' => 'Onboarding & offboarding',
        'd' => 'Checklist digital untuk karyawan masuk dan keluar, dibuat dari template. Setiap tugas punya penanggung jawab (HR, IT, atasan, Finance).',
        'langkah' => ['Pilih karyawan, jenis (onboarding atau offboarding), dan tanggal target → "Buat checklist".', 'Centang tugas yang sudah selesai. Progres tampil sebagai persentase.'],
    ],
    'reimburse.index' => [
        't' => 'Reimbursement',
        'd' => 'Penggantian biaya (kesehatan, transport, perjalanan dinas) yang diajukan karyawan dari ponsel, disetujui Finance, dan dibayarkan bersama payroll berikutnya.',
        'tips' => ['Persetujuan dilakukan di menu Persetujuan.'],
    ],
    'persetujuan.index' => [
        't' => 'Kotak persetujuan',
        'd' => 'Pengajuan yang menunggu keputusan Anda: kontrak baru, perpanjangan, addendum, kebutuhan tenaga, pembayaran, payroll, serta cuti, lembur, koreksi, dan reimbursement karyawan.',
        'langkah' => ['Periksa ringkasan dan snapshot isi pengajuan.', 'Klik Setujui, atau Tolak dengan alasan (wajib).', 'Pengajuan berlanjut ke langkah berikutnya sesuai alur.'],
        'tips' => ['Anda hanya melihat langkah yang menjadi wewenang peran Anda.', 'Pembuat pengajuan tidak menjadi satu-satunya penyetuju.'],
    ],
    'kepatuhan.index' => [
        't' => 'Temuan kepatuhan',
        'd' => 'Hasil pemeriksaan aturan otomatis (PAT 01–06, DW 05): fakta, dasar aturan, tingkat risiko, penanggung jawab, tenggat, dan bukti. Sistem menampilkan indikator, bukan menetapkan akibat hukum.',
        'isi' => ['Risiko: tinggi (merah), sedang (kuning), rendah (abu-abu).', 'Tombol "Jalankan pemeriksaan sekarang" menjalankan semua aturan sekarang; otomatis juga setiap hari pukul 06.00 WIB.'],
        'langkah' => ['Buka temuan, isi tindak lanjut dan bukti, ubah statusnya, lalu Simpan.'],
    ],
    'kepatuhan.show' => ['ref' => 'kepatuhan.index', 't' => 'Rincian temuan'],
    'peraturan.index' => [
        't' => 'Pustaka Peraturan',
        'd' => 'Daftar peraturan ketenagakerjaan yang dipakai aplikasi, relasi antar peraturan (mengubah, mencabut, melaksanakan), versi, dan kajian dampaknya.',
    ],
    'peraturan.show' => ['ref' => 'peraturan.index', 't' => 'Rincian peraturan'],
    'peraturan.aturan' => [
        't' => 'Aturan aplikasi & parameter',
        'd' => 'Kode kontrol (PAT, DW, PAY) beserta sumber pasal, tanggal efektif, versi parameter, dan contoh perhitungan. Setiap transaksi menyimpan versi aturan yang dipakai.',
    ],
    'laporan.index' => [
        't' => 'Laporan',
        'd' => '11 laporan siap pakai: personel, kontrak akan berakhir, tanpa scan, riwayat kontrak, hari kerja DW, biaya DW, kewajiban, kelengkapan dokumen, temuan, peraturan, dan log unduh.',
        'tips' => ['Klik laporan untuk melihatnya, lalu "Ekspor CSV" untuk membukanya di Excel. Setiap ekspor tercatat di log.'],
    ],
    'laporan.show' => ['ref' => 'laporan.index', 't' => 'Laporan'],
    'impor.index' => [
        't' => 'Impor data',
        'd' => 'Memasukkan data kontrak dalam jumlah banyak dari Excel format standar, sekaligus menautkan PDF kontrak dari berkas ZIP.',
        'langkah' => [
            'Pilih jenis data: Kontrak karyawan atau Daily worker.',
            'Pilih berkas Excel (.xlsx) dengan format kolom seperti dijelaskan di kanan.',
            'Bila ada, pilih ZIP berisi PDF kontrak. Nama PDF dicocokkan dengan nama personel.',
            'Klik "Impor ke staging". Hasilnya tampil per baris: nilai asli, hasil normalisasi, dan catatan.',
            'Perbaiki baris bertanda "perlu koreksi" langsung di profil personel atau kontraknya.',
        ],
        'tips' => ['Berkas yang sama persis tidak diimpor dua kali.', 'Tanggal yang tidak lengkap tidak ditebak oleh sistem.'],
    ],
    'impor.show' => [
        't' => 'Hasil impor',
        'd' => 'Setiap baris Excel yang diimpor: nilai asli sel, hasil normalisasi, catatan masalah, dan personel yang terbentuk.',
        'tips' => ['Baris berlatar kuning masuk antrean koreksi. Klik nomor personel untuk memperbaikinya.'],
    ],
    'pengaturan.index' => [
        't' => 'Pengaturan',
        'd' => 'Pengguna dan perannya, interval pengingat, riwayat impor, parameter, dan status integrasi.',
        'langkah' => [
            'Tambah pengguna: "+ Pengguna" → isi nama, email, kata sandi, peran; untuk HOD pilih departemen, untuk karyawan tautkan ke personelnya → Simpan.',
            'Klik "Nonaktifkan" pada daftar pengguna untuk menutup akses seseorang.',
            'Ubah interval pengingat (mis. 90, 60, 30, 14, 7) lalu Simpan.',
        ],
    ],
    'audit' => [
        't' => 'Jejak audit',
        'd' => 'Catatan siapa melakukan apa dan kapan: membaca berkas, mengunduh, mengubah data, menyetujui, dan mengimpor, lengkap dengan alamat IP.',
        'tips' => ['Gunakan kolom cari dan pilihan aksi untuk menelusuri kejadian tertentu.'],
    ],
    // Aplikasi ponsel (Layanan Mandiri) – per tab
    'saya' => [
        'home' => ['t' => 'Beranda', 'd' => 'Absen masuk dan pulang, pintasan pengajuan, penugasan (daily worker), dan pengumuman.', 'langkah' => [
            'Tekan "Masuk" saat tiba di hotel. Izinkan akses lokasi bila diminta; jarak Anda dari lokasi kerja dicatat.',
            'Tekan "Pulang" saat selesai bekerja.',
            'Daily worker: tekan "Terima" pada penugasan baru di daftar "Penugasan saya".',
        ], 'tips' => ['Absen di luar area hotel tetap tercatat, tetapi ditandai untuk ditinjau atasan.', 'Lupa absen? Ajukan koreksi dari tab Jadwal.']],
        'jadwal' => ['t' => 'Jadwal & kehadiran', 'd' => 'Jadwal shift dua minggu, riwayat kehadiran, dan pengajuan koreksi bila lupa absen.', 'langkah' => [
            'Buka "Ajukan koreksi kehadiran".', 'Pilih tanggal, isi jam masuk/pulang yang benar dan alasannya, lalu kirim.', 'Atasan atau HR akan menyetujui; catatan lama tetap tersimpan.',
        ]],
        'slip' => ['t' => 'Slip gaji', 'd' => 'Slip gaji bulanan dan THR yang sudah dirilis Finance. Tekan salah satu slip untuk melihat rinciannya, lalu "Cetak / simpan PDF".', 'tips' => ['Slip baru muncul setelah payroll disetujui dan ditandai dibayar.']],
        'ajukan' => ['t' => 'Pengajuan', 'd' => 'Saldo cuti, formulir cuti, lembur, dan reimbursement, serta status semua pengajuan Anda.', 'langkah' => ['Izin tugas luar: tab Pengajuan → "Izin tugas luar" → isi tanggal, jam masuk & keluar, tujuan, dan keperluan → "Kirim ke HRD". Setelah disetujui, kehadiran tercatat hadir tanpa absen di kantor.', 
            'Pilih jenis pengajuan (cuti, lembur, atau reimbursement).', 'Isi tanggal, jam atau nominal, dan alasan, lalu tekan "Kirim pengajuan".', 'Pantau statusnya di "Status pengajuan": menunggu, disetujui, atau ditolak.',
        ], 'tips' => ['Cuti ditolak otomatis bila saldo tidak mencukupi.']],
        'dokumen' => ['t' => 'Kontrak & dokumen saya', 'd' => 'Kontrak kerja, dokumen pribadi yang sudah dirilis HR, dan aset yang Anda pegang. Tekan dokumen untuk membukanya.'],
        'profil' => ['t' => 'Profil', 'd' => 'Data diri dan kepegawaian Anda. Bila ada yang keliru, sampaikan ke HR.', 'langkah' => ['Ganti pas foto: ketuk "Unggah/Ganti pas foto" lalu pilih atau ambil foto. Foto dikompres otomatis di ponsel menjadi JPG < 200 KB sehingga hemat kuota.', 'Untuk memasang PERSONA di layar utama: Android/Chrome → menu ⋮ → "Tambahkan ke layar utama"; iPhone/Safari → Bagikan → "Tambah ke Layar Utama".']],
    ],
];
