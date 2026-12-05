<?php

/*
 * Tugas pokok, fungsi, dan panduan penggunaan PERSONA untuk setiap kelompok pengguna.
 * Ditampilkan di menu "Peran & Tugas". Kunci array = nilai kolom users.role.
 *
 * menu  : nama rute yang paling sering dipakai peran ini (ditautkan bila pengguna berhak membukanya).
 * rutin : panduan per irama kerja. Setiap langkah: [teks, nama rute atau null].
 */
return [
    'owner' => [
        'nama' => 'Direksi / Pemilik grup',
        'ikon' => 'chart',
        'ringkas' => 'Mengarahkan kebijakan SDM grup dan mengambil keputusan atas kontrak, payroll, dan risiko kepatuhan.',
        'cakupan' => 'Melihat seluruh PT dalam grup (bisa memilih satu PT atau "Semua PT").',
        'tugas' => [
            'Menetapkan kebijakan SDM, struktur organisasi, dan anggaran tenaga kerja setiap PT.',
            'Menyetujui kontrak kerja, perpanjangan, dan pengangkatan sesuai kewenangan.',
            'Menyetujui payroll setiap periode sebelum dibayarkan.',
            'Memantau risiko hukum ketenagakerjaan dan memastikan tindak lanjutnya.',
        ],
        'fungsi' => [
            'Membaca ringkasan grup di Beranda: jumlah personel, komposisi status, kontrak berakhir, temuan kepatuhan.',
            'Memberi keputusan di menu Persetujuan.',
            'Membandingkan PT melalui Laporan dan mengekspornya untuk rapat direksi.',
            'Menelusuri siapa mengubah apa di Jejak Audit.',
        ],
        'menu' => ['beranda', 'persetujuan.index', 'laporan.index', 'kepatuhan.index', 'personel.index', 'audit'],
        'rutin' => [
            'Setiap hari' => [
                ['Buka Beranda dan lihat kartu "perlu perhatian".', 'beranda'],
                ['Selesaikan antrean di Persetujuan: kontrak, perpanjangan, dan pengajuan besar.', 'persetujuan.index'],
            ],
            'Setiap periode payroll' => [
                ['Periksa ringkasan payroll setiap PT yang berstatus "diajukan".', 'payroll.index'],
                ['Setujui atau kembalikan dengan catatan di Persetujuan.', 'persetujuan.index'],
            ],
            'Setiap bulan' => [
                ['Tinjau temuan kepatuhan yang masih terbuka dan penanggung jawabnya.', 'kepatuhan.index'],
                ['Unduh laporan SDM grup untuk rapat bulanan.', 'laporan.index'],
            ],
        ],
    ],

    'hr' => [
        'nama' => 'HR (grup atau PT)',
        'ikon' => 'users',
        'ringkas' => 'Mengelola seluruh siklus karyawan: rekrutmen, kontrak, kehadiran, administrasi, sampai keluar.',
        'cakupan' => 'HR grup melihat semua PT. HR PT hanya melihat PT tempatnya bertugas.',
        'tugas' => [
            'Memelihara data personel, struktur organisasi, jabatan, dan lokasi kerja.',
            'Menyusun, memperpanjang, dan mengakhiri kontrak sesuai aturan PKWT/PKWTT.',
            'Mengatur jadwal shift dan memastikan kehadiran tercatat benar.',
            'Mengelola cuti, lembur, surat HR, pelatihan, aset, dan on/offboarding.',
            'Menindaklanjuti temuan kepatuhan dan menyiapkan data untuk payroll.',
        ],
        'fungsi' => [
            'Menambah dan memperbarui personel beserta dokumennya (KTP, BPJS, rekening).',
            'Membuat kontrak dari templat, mengajukan persetujuan, dan mengarsip naskah bertanda tangan.',
            'Menyusun jadwal shift dan memantau kehadiran hari ini per lokasi (geofence).',
            'Menerbitkan surat HR bernomor otomatis per PT.',
            'Mengimpor data awal dari Excel.',
        ],
        'menu' => ['personel.index', 'organisasi', 'kontrak.index', 'dw.index', 'kehadiran.live', 'kehadiran.jadwal', 'kehadiran.cuti', 'surat.index', 'checklist.index', 'pelatihan.index', 'kepatuhan.index'],
        'rutin' => [
            'Setiap hari' => [
                ['Cek Kehadiran Hari Ini: siapa belum absen, terlambat, atau absen di luar lokasi.', 'kehadiran.live'],
                ['Proses pengajuan cuti, lembur, dan koreksi absen yang masuk.', 'kehadiran.cuti'],
                ['Lengkapi data personel yang masih "perlu verifikasi".', 'personel.index'],
            ],
            'Setiap minggu' => [
                ['Susun atau perbarui jadwal shift minggu depan.', 'kehadiran.jadwal'],
                ['Periksa kontrak yang berakhir dalam 60 hari, lalu ajukan perpanjangan atau pengakhiran.', 'kontrak.index'],
                ['Verifikasi hari kerja dan penugasan pekerja harian.', 'dw.index'],
            ],
            'Setiap periode payroll' => [
                ['Kunci rekap kehadiran periode cut-off (21 s.d. 20).', 'kehadiran.rekap'],
                ['Jalankan daftar periksa persiapan payroll di menu Panduan.', 'panduan'],
            ],
            'Setiap bulan' => [
                ['Tindak lanjuti temuan kepatuhan yang menjadi tanggung jawab HR.', 'kepatuhan.index'],
                ['Selesaikan checklist on/offboarding dan surat yang tertunda.', 'checklist.index'],
            ],
        ],
    ],

    'hod' => [
        'nama' => 'Kepala departemen',
        'ikon' => 'briefcase',
        'ringkas' => 'Memimpin tim di departemen atau gerainya dan menjadi pemberi persetujuan pertama.',
        'cakupan' => 'Hanya personel di departemen yang dipimpinnya, di PT-nya sendiri.',
        'tugas' => [
            'Memastikan tim hadir sesuai jadwal dan kebutuhan operasional terpenuhi.',
            'Menyetujui cuti, lembur, dan koreksi absen anggota tim.',
            'Mengajukan kebutuhan pekerja harian dan memverifikasi hari kerjanya.',
            'Memberi masukan untuk perpanjangan kontrak anggota tim.',
        ],
        'fungsi' => [
            'Melihat kehadiran tim hari ini dan riwayatnya.',
            'Memberi keputusan pengajuan tim di menu Persetujuan.',
            'Membuat permintaan pekerja harian dan memverifikasi hari kerja.',
        ],
        'menu' => ['beranda', 'persetujuan.index', 'kehadiran.live', 'kehadiran.jadwal', 'kehadiran.cuti', 'dw.index', 'personel.index'],
        'rutin' => [
            'Setiap hari' => [
                ['Cek siapa di tim yang belum hadir atau terlambat.', 'kehadiran.live'],
                ['Setujui atau tolak pengajuan cuti dan lembur tim.', 'persetujuan.index'],
                ['Verifikasi hari kerja pekerja harian di unit Anda.', 'dw.index'],
            ],
            'Setiap minggu' => [
                ['Periksa jadwal shift minggu depan dan sampaikan perubahan ke HR.', 'kehadiran.jadwal'],
                ['Ajukan kebutuhan pekerja harian untuk acara atau musim ramai.', 'dw.index'],
            ],
            'Menjelang kontrak berakhir' => [
                ['Beri penilaian dan rekomendasi perpanjangan saat HR meminta.', 'persetujuan.index'],
            ],
        ],
    ],

    'finance' => [
        'nama' => 'Finance (grup atau PT)',
        'ikon' => 'money',
        'ringkas' => 'Menghitung dan membayar hak karyawan dengan benar dan tepat waktu.',
        'cakupan' => 'Finance grup melihat semua PT. Finance PT hanya melihat PT-nya sendiri.',
        'tugas' => [
            'Menghitung payroll setiap periode: gaji, tunjangan, insentif, lembur, potongan.',
            'Menghitung iuran BPJS dan PPh 21 sesuai parameter setiap PT.',
            'Memproses reimbursement dan pembayaran upah pekerja harian.',
            'Merilis slip gaji dan menyiapkan laporan biaya tenaga kerja.',
        ],
        'fungsi' => [
            'Membuat periode payroll, menghitung, lalu mengajukan ke Direksi.',
            'Mengatur komponen gaji, insentif, dan service charge.',
            'Mencatat pembayaran dan merilis slip ke ponsel karyawan.',
        ],
        'menu' => ['payroll.index', 'payroll.komponen', 'hak.index', 'reimburse.index', 'dw.pembayaran', 'laporan.index'],
        'rutin' => [
            'Setiap minggu' => [
                ['Proses reimbursement yang sudah disetujui.', 'reimburse.index'],
                ['Bayar upah pekerja harian yang hari kerjanya sudah diverifikasi.', 'dw.pembayaran'],
            ],
            'Setiap periode payroll' => [
                ['Pastikan HR sudah mengunci rekap kehadiran.', 'kehadiran.rekap'],
                ['Hitung payroll, periksa selisih dengan bulan lalu, lalu ajukan.', 'payroll.index'],
                ['Setelah disetujui, catat pembayaran dan rilis slip gaji.', 'payroll.index'],
            ],
            'Setiap bulan' => [
                ['Perbarui parameter bila ada perubahan UMK, BPJS, atau PPh 21.', 'payroll.komponen'],
                ['Unduh laporan biaya tenaga kerja per PT.', 'laporan.index'],
            ],
        ],
    ],

    'legal' => [
        'nama' => 'Legal & Compliance',
        'ikon' => 'shield',
        'ringkas' => 'Menjaga hubungan kerja di seluruh grup tetap sesuai peraturan.',
        'cakupan' => 'Melihat kontrak, berkas, dan temuan kepatuhan seluruh PT.',
        'tugas' => [
            'Meninjau naskah kontrak dan templat surat sebelum dipakai.',
            'Memantau risiko PKWT yang melewati batas, pekerja harian 21 hari, dan klausul masa percobaan.',
            'Memelihara pustaka peraturan dan aturan internal.',
            'Menyiapkan bukti saat audit atau pemeriksaan.',
        ],
        'fungsi' => [
            'Membaca dan mengunduh naskah kontrak serta dokumen personel.',
            'Mengelola temuan kepatuhan: menetapkan penanggung jawab dan menutupnya.',
            'Memperbarui pustaka peraturan dan aturan pemeriksaan otomatis.',
            'Menelusuri riwayat perubahan di Jejak Audit.',
        ],
        'menu' => ['kepatuhan.index', 'kontrak.index', 'dokumen.index', 'peraturan.index', 'audit', 'laporan.index'],
        'rutin' => [
            'Setiap minggu' => [
                ['Tinjau temuan kepatuhan baru dan tetapkan penanggung jawabnya.', 'kepatuhan.index'],
                ['Periksa kontrak baru yang menunggu tanda tangan.', 'kontrak.index'],
            ],
            'Setiap bulan' => [
                ['Pastikan temuan berisiko tinggi sudah ditutup dengan bukti.', 'kepatuhan.index'],
                ['Perbarui pustaka peraturan bila ada aturan baru.', 'peraturan.index'],
            ],
            'Saat audit' => [
                ['Unduh naskah kontrak dan dokumen yang diminta.', 'dokumen.index'],
                ['Tunjukkan jejak audit perubahan data terkait.', 'audit'],
            ],
        ],
    ],

    'admin' => [
        'nama' => 'Administrator sistem',
        'ikon' => 'cog',
        'ringkas' => 'Menjaga PERSONA berjalan: pengguna, hak akses, PT, dan pengaturan.',
        'cakupan' => 'Pengaturan seluruh grup. Tidak membuka data gaji.',
        'tugas' => [
            'Membuat dan menonaktifkan akun pengguna serta menetapkan perannya.',
            'Menambah PT baru beserta lokasi kerja dan departemennya.',
            'Mengimpor data awal dan menjaga kualitas data master.',
            'Memantau jejak audit dan keamanan akses.',
        ],
        'fungsi' => [
            'Mengelola pengguna dan perannya di menu Pengaturan.',
            'Menambah PT serta mengatur lokasi kerja dan radius geofence di Organisasi.',
            'Menjalankan impor data dari Excel dan meninjau hasilnya.',
        ],
        'menu' => ['pengaturan.index', 'organisasi', 'impor.index', 'audit', 'kepatuhan.index'],
        'rutin' => [
            'Saat ada perubahan' => [
                ['Buat akun untuk karyawan atau staf baru, nonaktifkan yang keluar.', 'pengaturan.index'],
                ['Tambahkan PT, lokasi, atau departemen baru.', 'organisasi'],
            ],
            'Setiap bulan' => [
                ['Tinjau jejak audit untuk aktivitas yang tidak wajar.', 'audit'],
                ['Pastikan setiap lokasi memiliki koordinat dan radius geofence.', 'organisasi'],
            ],
        ],
    ],

    'personel' => [
        'nama' => 'Karyawan & pekerja harian',
        'ikon' => 'clock',
        'ringkas' => 'Memakai PERSONA dari ponsel untuk absen, pengajuan, dan melihat hak sendiri.',
        'cakupan' => 'Hanya data dirinya sendiri.',
        'tugas' => [
            'Absen masuk dan pulang di lokasi kerja sesuai jadwal.',
            'Mengajukan cuti, izin, lembur, dan koreksi absen tepat waktu.',
            'Menjaga data diri dan dokumen tetap benar.',
        ],
        'fungsi' => [
            'Absen GPS dan foto dari ponsel; sistem memeriksa jarak ke lokasi kerja.',
            'Melihat jadwal shift, sisa cuti, dan slip gaji.',
            'Pekerja harian: menerima penugasan dan melihat riwayat hari kerja serta upah.',
        ],
        'menu' => ['saya'],
        'rutin' => [
            'Setiap hari kerja' => [
                ['Buka PERSONA di ponsel, tekan Absen masuk saat tiba di lokasi.', 'saya'],
                ['Tekan Absen pulang sebelum meninggalkan lokasi.', 'saya'],
            ],
            'Bila perlu' => [
                ['Ajukan cuti atau izin minimal sesuai aturan perusahaan.', 'saya'],
                ['Ajukan koreksi absen bila lupa absen atau GPS bermasalah.', 'saya'],
                ['Ajukan izin tugas luar bila bekerja di luar lokasi.', 'saya'],
            ],
            'Setiap gajian' => [
                ['Buka Slip untuk melihat rincian gaji dan potongan.', 'saya'],
            ],
        ],
    ],
];
