<?php

return [
    // Tanggal acuan aplikasi (kosong = hari ini). Berguna untuk demo/uji.
    'today' => env('PERSONA_DEMO_TODAY'),

    'import_dir' => env('PERSONA_IMPORT_DIR', 'storage/app/import'),

    'max_upload_kb' => 20480, // KON 01: 20 MB per berkas

    'allowed_mimes' => ['pdf', 'jpg', 'jpeg', 'png', 'docx'],

    'reminder_days' => [90, 60, 30, 14, 7],

    // Tampilkan tombol "masuk sebagai akun demo" di halaman depan & halaman masuk.
    // Hanya akun berakhiran @{demo_domain}. Matikan (false) setelah aplikasi dipakai sungguhan.
    'demo_login' => env('PERSONA_DEMO_LOGIN', true),
    'demo_domain' => 'persona.test',

    'roles' => [
        'admin' => 'Administrator Teknis',
        'owner' => 'Pemilik / CEO / OR',
        'hr' => 'HR',
        'hod' => 'Kepala Departemen (HOD)',
        'finance' => 'Finance',
        'legal' => 'Legal / Compliance',
        'personel' => 'Personel / Daily Worker',
    ],

    // Izin dipisahkan (rancangan bab 2): lihat metadata, baca berkas, unggah, revisi, setujui, unduh, ekspor
    'permissions' => [
        'personel.lihat' => ['admin', 'owner', 'hr', 'hod', 'finance', 'legal'],
        'personel.kelola' => ['hr'],
        'impor.kelola' => ['hr', 'admin'],
        'pelatihan.lihat' => ['admin', 'owner', 'hr', 'hod', 'finance', 'legal'],
        'pelatihan.kelola' => ['hr'],
        'personel.sensitif' => ['hr', 'finance'],
        'kontrak.lihat' => ['admin', 'owner', 'hr', 'legal', 'finance'],
        'kontrak.kelola' => ['hr'],
        'berkas.baca' => ['owner', 'hr', 'legal'],
        'berkas.unggah' => ['hr'],
        'berkas.unduh' => ['hr', 'legal'],
        'dw.lihat' => ['admin', 'owner', 'hr', 'hod', 'finance'],
        'dw.kelola' => ['hr', 'hod'],
        'dw.verifikasi' => ['hod', 'hr'],
        'bayar.kelola' => ['finance', 'hr'],
        'hak.lihat' => ['owner', 'hr', 'finance'],
        'persetujuan.lihat' => ['owner', 'hr', 'hod', 'finance', 'legal'],
        'kepatuhan.lihat' => ['owner', 'hr', 'legal', 'admin'],
        'kepatuhan.kelola' => ['hr', 'legal'],
        'peraturan.lihat' => ['owner', 'hr', 'legal', 'admin', 'finance'],
        'peraturan.kelola' => ['legal', 'hr'],
        'laporan.lihat' => ['owner', 'hr', 'finance', 'legal'],
        'laporan.ekspor' => ['hr', 'owner'],
        'pengaturan.kelola' => ['admin'],
        'audit.lihat' => ['admin', 'owner', 'legal'],
    ],

    'categories' => [
        'PKWT' => 'PKWT',
        'PKWTT' => 'PKWTT (Tetap)',
        'HARIAN' => 'Daily Worker (Perjanjian Harian)',
        'MAGANG' => 'Magang',
        'VENDOR' => 'Tenaga Vendor',
        'BELUM' => 'Belum ditetapkan',
    ],

    'document_status' => [
        'draf' => 'Draf',
        'diperiksa' => 'Diperiksa',
        'disetujui_ttd' => 'Disetujui untuk ditandatangani',
        'menunggu_ttd' => 'Menunggu tanda tangan',
        'bertanda_tangan' => 'Bertanda tangan',
        'digantikan' => 'Digantikan',
        'dibatalkan' => 'Dibatalkan',
        'diarsipkan' => 'Diarsipkan',
    ],

    'evidence_status' => [
        'lengkap' => 'Bukti lengkap',
        'belum_lengkap' => 'Bukti belum lengkap',
        'tanpa_scan' => 'Tanpa scan',
    ],

    'time_status' => [
        'belum_mulai' => 'Belum mulai',
        'dalam_periode' => 'Dalam periode',
        'mendekati_akhir' => 'Mendekati akhir',
        'terlewati' => 'Tanggal akhir terlewati',
        'selesai' => 'Selesai setelah tindak lanjut',
        'tanpa_akhir' => 'Tanpa tanggal akhir',
        'belum_lengkap' => 'Periode belum lengkap',
    ],

    'doc_categories' => [
        'naskah_ttd' => 'Naskah bertanda tangan',
        'lampiran' => 'Lampiran kontrak',
        'bukti_pencatatan' => 'Bukti pencatatan',
        'bukti_serah_terima' => 'Bukti penyerahan salinan',
        'draf' => 'Draf (DOCX)',
        'identitas' => 'Identitas (KTP/KK)',
        'sertifikat' => 'Sertifikat',
        'surat_pengangkatan' => 'Surat pengangkatan',
        'surat_keterangan' => 'Surat keterangan',
        'bpjs' => 'Kartu BPJS',
        'npwp' => 'NPWP',
        'rekening' => 'Buku rekening',
        'pas_foto' => 'Pas foto',
        'bukti_bayar' => 'Bukti pembayaran',
        'naskah_peraturan' => 'Naskah peraturan',
        'evaluasi' => 'Evaluasi kinerja',
    ],

    // Dokumen yang diharapkan per personel (kelengkapan data)
    'required_docs' => ['identitas', 'pas_foto', 'bpjs', 'rekening'],
];
