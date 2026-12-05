<?php

namespace Database\Seeders;

use App\Models\AppRule;
use App\Models\ChecklistTemplate;
use App\Models\Holiday;
use App\Models\ImpactReview;
use App\Models\LeaveType;
use App\Models\LetterTemplate;
use App\Models\PayrollComponent;
use App\Models\Regulation;
use App\Models\RegulationRelation;
use App\Models\RegulationVersion;
use App\Models\Setting;
use App\Models\Shift;
use Illuminate\Database\Seeder;

class ReferenceSeeder extends Seeder
{
    public function run(): void
    {
        // Perusahaan, lokasi, dan departemen dibuat per PT (menu Organisasi) atau oleh DemoSeeder untuk data contoh.

        foreach ([
            ['P', 'Pagi', '07:00', '15:00', false, '#0ea5e9'], ['S', 'Siang', '15:00', '23:00', false, '#f59e0b'],
            ['M', 'Malam', '23:00', '07:00', true, '#6366f1'], ['N', 'Office', '08:00', '17:00', false, '#10b981'],
            ['E', 'Event', '10:00', '22:00', false, '#ec4899'], ['TP', 'Gerai pagi', '09:30', '17:30', false, '#14b8a6'],
            ['TS', 'Gerai siang', '14:00', '22:00', false, '#f97316'], ['L', 'Libur', '00:00', '00:00', false, '#94a3b8'],
        ] as [$code, $name, $s, $e, $x, $col]) {
            Shift::create(['code' => $code, 'name' => $name, 'start_time' => $s, 'end_time' => $e, 'crosses_midnight' => $x, 'color' => $col, 'is_off' => $code === 'L', 'break_minutes' => $code === 'L' ? 0 : 60]);
        }

        foreach ([['2026-08-17', 'Hari Kemerdekaan RI'], ['2026-12-24', 'Cuti bersama Natal', true], ['2026-12-25', 'Hari Raya Natal'], ['2027-01-01', 'Tahun Baru 2027']] as $h) {
            Holiday::create(['date' => $h[0], 'name' => $h[1], 'is_collective_leave' => $h[2] ?? false]);
        }

        foreach ([['CT', 'Cuti Tahunan', 12, true, false], ['CS', 'Sakit dengan surat dokter', 0, true, true], ['CM', 'Cuti Melahirkan', 90, true, true],
            ['CK', 'Cuti Khusus (menikah/duka)', 3, true, false], ['CTB', 'Cuti di luar tanggungan', 0, false, false]] as [$c, $n, $q, $p, $a]) {
            LeaveType::create(['code' => $c, 'name' => $n, 'annual_quota' => $q, 'is_paid' => $p, 'needs_attachment' => $a]);
        }

        foreach ([
            ['GAPOK', 'Gaji Pokok', 'pendapatan', true, true, true, 1], ['T_JAB', 'Tunjangan Jabatan', 'pendapatan', true, true, true, 2],
            ['T_HADIR', 'Tunjangan Kehadiran (per hari)', 'pendapatan', false, true, false, 3], ['T_TRANS', 'Tunjangan Transport', 'pendapatan', true, true, false, 4],
            ['SERVICE', 'Service Charge', 'pendapatan', false, true, false, 5], ['INSENTIF', 'Insentif Penjualan', 'pendapatan', false, true, false, 6], ['KASBON', 'Potongan Kasbon', 'potongan', true, false, false, 90],
            ['KOPERASI', 'Iuran Koperasi', 'potongan', true, false, false, 91],
        ] as [$c, $n, $t, $f, $tx, $b, $s]) {
            PayrollComponent::create(['code' => $c, 'name' => $n, 'type' => $t, 'is_fixed' => $f, 'taxable' => $tx, 'bpjs_base' => $b, 'sort' => $s]);
        }

        LetterTemplate::create(['code' => 'SKK', 'name' => 'Surat Keterangan Kerja', 'number_format' => '{seq}/SKK/HRD-{pt}/{roman}/{year}',
            'body' => "Yang bertanda tangan di bawah ini, HRD {{perusahaan}}, menerangkan bahwa:\n\nNama: {{nama}}\nNomor Personel: {{nomor}}\nJabatan: {{jabatan}}\nDepartemen: {{departemen}}\n\nadalah benar personel {{perusahaan}} sejak {{tanggal_masuk}} sampai dengan surat ini diterbitkan.\n\nSurat keterangan ini dibuat untuk keperluan {{keperluan}}.\n\n{{kota}}, {{tanggal}}\n\nHuman Resources Department"]);
        LetterTemplate::create(['code' => 'SPK', 'name' => 'Surat Pemberitahuan Akhir Kontrak', 'number_format' => '{seq}/SPAK/HRD-{pt}/{roman}/{year}',
            'body' => "Kepada Yth.\n{{nama}}\n{{jabatan}} – {{departemen}}\n\nDengan hormat,\n\nBersama surat ini kami memberitahukan bahwa perjanjian kerja Saudara akan berakhir pada {{akhir_kontrak}}. Keputusan perpanjangan akan disampaikan setelah evaluasi kepala departemen.\n\n{{kota}}, {{tanggal}}\n\nHuman Resources Department\n{{perusahaan}}"]);
        LetterTemplate::create(['code' => 'SPG', 'name' => 'Surat Pengalaman Kerja', 'number_format' => '{seq}/SPG/HRD-{pt}/{roman}/{year}',
            'body' => "Dengan ini kami menerangkan bahwa {{nama}} telah bekerja di {{perusahaan}} sebagai {{jabatan}} pada departemen {{departemen}} sejak {{tanggal_masuk}}.\n\nSelama bekerja yang bersangkutan menunjukkan dedikasi yang baik.\n\n{{kota}}, {{tanggal}}\n\nHuman Resources Department"]);

        foreach ([
            ['onboarding', 'Tanda tangan perjanjian kerja & serahkan salinan', 'hr'], ['onboarding', 'Kumpulkan KTP, KK, NPWP, buku rekening', 'hr'],
            ['onboarding', 'Daftarkan BPJS Ketenagakerjaan & Kesehatan', 'hr'], ['onboarding', 'Serahkan seragam & ID card', 'hr'],
            ['onboarding', 'Orientasi departemen & K3', 'hod'], ['onboarding', 'Buat akun layanan mandiri', 'admin'],
            ['offboarding', 'Evaluasi akhir & keputusan perpanjangan', 'hod'], ['offboarding', 'Pengembalian seragam, kunci, ID card', 'hr'],
            ['offboarding', 'Hitung kompensasi PKWT / hak akhir', 'finance'], ['offboarding', 'Nonaktifkan akses aplikasi & absensi', 'admin'],
            ['offboarding', 'Terbitkan surat pengalaman kerja', 'hr'],
        ] as $i => [$k, $t, $r]) {
            ChecklistTemplate::create(['kind' => $k, 'task' => $t, 'owner_role' => $r, 'sort' => $i]);
        }

        Setting::create(['key' => 'reminder_days', 'value' => [90, 60, 30, 14, 7], 'description' => 'Interval pengingat akhir kontrak (hari sebelum tanggal akhir)']);
        Setting::create(['key' => 'max_upload_mb', 'value' => [20], 'description' => 'Batas ukuran unggahan per berkas (MB)']);
        Setting::create(['key' => 'dw_day_limit', 'value' => [21], 'description' => 'Batas hari kerja daily worker per bulan']);
        Setting::create(['key' => 'retention_default', 'value' => ['Masa hubungan kerja + 10 tahun'], 'description' => 'Retensi default dokumen kontrak (perlu disetujui)']);

        $this->regulations();
    }

    protected function regulations(): void
    {
        $r = fn ($a) => Regulation::create($a + ['recorded_date' => '2026-11-24']);
        $uu13 = $r(['code' => 'UU-13-2003', 'category' => 'UU', 'number' => '13', 'year' => 2003, 'title' => 'Ketenagakerjaan', 'issuer' => 'DPR & Presiden RI', 'enacted_date' => '2003-03-25', 'effective_date' => '2003-03-25', 'status' => 'diubah_sebagian', 'reviewed_by' => 'Legal', 'summary' => 'Undang-undang pokok ketenagakerjaan; sebagian pasal diubah oleh UU 6/2023 dan dimaknai putusan MK.']);
        $uu6 = $r(['code' => 'UU-6-2023', 'category' => 'UU', 'number' => '6', 'year' => 2023, 'title' => 'Penetapan Perppu 2/2022 tentang Cipta Kerja menjadi Undang-Undang', 'issuer' => 'DPR & Presiden RI', 'enacted_date' => '2023-03-31', 'effective_date' => '2023-03-31', 'status' => 'diubah_sebagian', 'reviewed_by' => 'Legal', 'summary' => 'Mengubah klaster ketenagakerjaan UU 13/2003 (PKWT, alih daya, waktu kerja, PHK).']);
        $pp35 = $r(['code' => 'PP-35-2021', 'category' => 'PP', 'number' => '35', 'year' => 2021, 'title' => 'PKWT, Alih Daya, Waktu Kerja dan Waktu Istirahat, serta PHK', 'issuer' => 'Presiden RI', 'enacted_date' => '2021-02-02', 'effective_date' => '2021-02-02', 'official_url' => 'https://jdih.djsn.go.id/assets/file/pp%2035%20tahun%202021.pdf', 'status' => 'berlaku', 'reviewed_by' => 'Legal & HR', 'summary' => 'Perjanjian harian (Ps. 10–11), larangan masa percobaan PKWT (Ps. 12), unsur & pencatatan kontrak (Ps. 13–14), kompensasi akhir PKWT (Ps. 15–17).']);
        $mk = $r(['code' => 'PMK-168-2023', 'category' => 'Putusan MK', 'number' => '168/PUU-XXI', 'year' => 2023, 'title' => 'Pengujian UU 6/2023 (klaster ketenagakerjaan)', 'issuer' => 'Mahkamah Konstitusi', 'enacted_date' => '2024-10-31', 'effective_date' => '2024-10-31', 'official_url' => 'https://www.mkri.id/perkara/persidangan/putusan?jenis=PUU&page=1&perPage=50&search=168%2FPUU-XXI%2F2023', 'status' => 'ditelaah', 'reviewed_by' => 'Legal', 'summary' => 'Pemaknaan antara lain jangka waktu PKWT paling lama 5 tahun termasuk perpanjangan; perlu dipetakan ke pasal & aturan aplikasi.']);
        $pp36 = $r(['code' => 'PP-36-2021', 'category' => 'PP', 'number' => '36', 'year' => 2021, 'title' => 'Pengupahan', 'issuer' => 'Presiden RI', 'enacted_date' => '2021-02-02', 'effective_date' => '2021-02-02', 'status' => 'diubah_sebagian', 'summary' => 'Ketentuan pokok pengupahan.']);
        $pp51 = $r(['code' => 'PP-51-2023', 'category' => 'PP', 'number' => '51', 'year' => 2023, 'title' => 'Perubahan atas PP 36/2021 tentang Pengupahan', 'issuer' => 'Presiden RI', 'enacted_date' => '2023-11-10', 'effective_date' => '2023-11-10', 'status' => 'diubah_sebagian', 'summary' => 'Formula penyesuaian upah minimum.']);
        $pp49 = $r(['code' => 'PP-49-2025', 'category' => 'PP', 'number' => '49', 'year' => 2025, 'title' => 'Perubahan Kedua atas PP 36/2021 tentang Pengupahan', 'issuer' => 'Presiden RI', 'official_url' => 'https://jdih.kemnaker.go.id/peraturan/detail/2802/peraturan-pemerintah-nomor-49-tahun-2025', 'status' => 'belum_ditelaah', 'summary' => 'Perlu ditelaah dampaknya terhadap parameter upah 2026.']);
        $pm6 = $r(['code' => 'PERMENAKER-6-2016', 'category' => 'Permenaker', 'number' => '6', 'year' => 2016, 'title' => 'Tunjangan Hari Raya Keagamaan bagi Pekerja/Buruh', 'issuer' => 'Menteri Ketenagakerjaan', 'enacted_date' => '2016-03-08', 'effective_date' => '2016-03-08', 'status' => 'berlaku', 'reviewed_by' => 'HR', 'summary' => 'THR untuk masa kerja ≥1 bulan; ≥12 bulan = 1 bulan upah; <12 bulan proporsional; pekerja harian berdasarkan rata-rata upah.']);
        $se = $r(['code' => 'SE-M3-2026', 'category' => 'SE Menaker', 'number' => 'M/3/HK.04.00/III', 'year' => 2026, 'title' => 'Pelaksanaan Pemberian THR Keagamaan Tahun 2026', 'issuer' => 'Menteri Ketenagakerjaan', 'official_url' => 'https://jdih.kemnaker.go.id/asset/data_puu/2026senaker003.pdf', 'status' => 'ditelaah', 'summary' => 'Pedoman THR tahunan disimpan sebagai dokumen terpisah.']);
        $uu27 = $r(['code' => 'UU-27-2022', 'category' => 'UU', 'number' => '27', 'year' => 2022, 'title' => 'Pelindungan Data Pribadi', 'issuer' => 'DPR & Presiden RI', 'enacted_date' => '2022-10-17', 'effective_date' => '2022-10-17', 'official_url' => 'https://peraturan.bpk.go.id/Details/229798/uu-no-27-tahun-2022', 'status' => 'berlaku', 'summary' => 'Dasar pemrosesan, hak subjek data, retensi & insiden.']);
        $pp58 = $r(['code' => 'PP-58-2023', 'category' => 'PP', 'number' => '58', 'year' => 2023, 'title' => 'Tarif Pemotongan PPh Pasal 21 (Tarif Efektif Rata-rata/TER)', 'issuer' => 'Presiden RI', 'enacted_date' => '2023-12-27', 'effective_date' => '2024-01-01', 'status' => 'ditelaah', 'summary' => 'Tabel TER kategori A/B/C untuk pemotongan bulanan. Parameter di aplikasi WAJIB dicocokkan dengan lampiran resmi.']);
        $umk = $r(['code' => 'KEPGUB-UMK-2026', 'category' => 'Kepgub', 'number' => '(diisi)', 'year' => 2025, 'title' => 'Upah Minimum Kabupaten/Kota Jawa Barat Tahun 2026 (Kota Bandung)', 'issuer' => 'Gubernur Jawa Barat', 'region' => 'Kota Bandung', 'status' => 'belum_ditelaah', 'summary' => 'Nilai UMK Kota Bandung 2026 belum diinput; menunggu naskah resmi.']);
        $pp = $r(['code' => 'PP-INTERNAL', 'category' => 'Kebijakan Internal', 'number' => 'PP', 'year' => 2025, 'title' => 'Peraturan Perusahaan (diisi per PT)', 'issuer' => 'Manajemen perusahaan', 'region' => 'Internal', 'status' => 'belum_ditelaah', 'summary' => 'Naskah aktual belum diberikan; placeholder untuk verifikasi implementasi.']);

        foreach ([
            [$uu6, $uu13, 'mengubah', 'Pasal 56–59, 61, 151–157 (klaster ketenagakerjaan)'], [$mk, $uu6, 'memaknai', 'Pasal 81 angka 12 (Pasal 56 UU 13/2003) – jangka waktu PKWT'],
            [$pp35, $uu6, 'melaksanakan', null], [$pp51, $pp36, 'mengubah', 'Pasal 26 (formula UM)'], [$pp49, $pp36, 'mengubah', 'Perubahan kedua'],
            [$se, $pm6, 'melaksanakan', 'Pedoman THR 2026'], [$umk, $pp36, 'melaksanakan', 'Penetapan UMK'],
        ] as [$from, $to, $rel, $art]) {
            RegulationRelation::create(['from_regulation_id' => $from->id, 'to_regulation_id' => $to->id, 'relation' => $rel, 'article' => $art]);
        }
        RegulationVersion::create(['regulation_id' => $pp35->id, 'edition' => 'Naskah asli LN 2021/45', 'obtained_date' => '2026-11-24', 'checked_by' => 'Legal', 'change_note' => 'Diunduh dari JDIH DJSN']);
        RegulationVersion::create(['regulation_id' => $uu13->id, 'edition' => 'Naskah asli 2003', 'obtained_date' => '2026-11-24', 'checked_by' => 'Legal']);
        RegulationVersion::create(['regulation_id' => $uu13->id, 'edition' => 'Konsolidasi internal pasca UU 6/2023 (bukan naskah resmi)', 'obtained_date' => '2026-11-24', 'checked_by' => 'Legal', 'change_note' => 'Salinan konsolidasi tidak menggantikan naskah resmi']);

        ImpactReview::create(['regulation_id' => $mk->id, 'title' => 'Batas 5 tahun rangkaian PKWT', 'article' => 'Pasal 56 UU 13/2003 jo. Pasal 81 angka 12 UU 6/2023',
            'before_text' => 'Jangka waktu PKWT diatur dalam PP (paling lama 5 tahun berdasarkan PP 35/2021).', 'after_text' => 'Dimaknai: jangka waktu PKWT paling lama 5 tahun termasuk perpanjangan (perlu dikonfirmasi dari amar putusan).',
            'reason' => 'Putusan MK 168/PUU-XXI/2023', 'affected_groups' => 'Personel PKWT dengan masa kerja panjang (mis. masuk 2008, 2012, 2014)',
            'affected_items' => 'Aturan PAT 01, template PKWT, laporan kontrak', 'pic' => 'Legal / Compliance', 'due_date' => '2026-12-15', 'status' => 'ditinjau']);
        ImpactReview::create(['regulation_id' => $pp49->id, 'title' => 'Penyesuaian parameter upah 2026', 'article' => 'Perubahan kedua PP 36/2021', 'reason' => 'Regulasi baru belum ditelaah',
            'affected_groups' => 'Seluruh personel bergaji bulanan & daily worker', 'affected_items' => 'Tarif DW, komponen gaji, rumus lembur', 'pic' => 'HR & Finance', 'due_date' => '2026-12-31', 'status' => 'draf']);

        $rules = [
            ['PAT 01', 'Pemeriksaan alasan & rangkaian durasi PKWT', $mk, 'PP 35/2021 Ps. 5–8; Putusan MK 168', 'PKWT', ['batas_tahun' => 5, 'termasuk_perpanjangan' => true], 'Masuk 2012, masih PKWT 2026 → temuan risiko tinggi.'],
            ['PAT 02', 'Larangan masa percobaan PKWT', $pp35, 'PP 35/2021 Ps. 12', 'PKWT', ['masa_percobaan_diizinkan' => false], 'Template PKWT tidak memiliki kolom masa percobaan.'],
            ['PAT 03', 'Kelengkapan unsur, tanda tangan & pencatatan', $pp35, 'PP 35/2021 Ps. 13–14', 'PKWT', ['batas_pencatatan_hari' => 3], null],
            ['PAT 04', 'Estimasi kompensasi akhir PKWT', $pp35, 'PP 35/2021 Ps. 15–16', 'PKWT', ['rumus' => 'masa_kerja_bulan / 12 × upah sebulan', 'minimal_bulan' => 1], '12 bulan × Rp5.000.000 → Rp5.000.000; 6 bulan → Rp2.500.000.'],
            ['PAT 05', 'PKWTT tanpa tanggal akhir', $uu13, 'UU 13/2003 Ps. 60', 'PKWTT', ['tanggal_akhir_wajib' => false], null],
            ['PAT 06', 'Kontrak berakhir → tugas pemeriksaan', null, 'Kebijakan internal', 'Semua', ['phk_otomatis' => false], null],
            ['PAT 07', 'Pencatatan temuan kepatuhan', null, 'Kebijakan internal', 'Semua', ['wajib' => ['fakta', 'dasar', 'risiko', 'PIC', 'tenggat', 'bukti']], null],
            ['DW 04', 'Hitung hari kerja aktual unik lintas departemen', $pp35, 'PP 35/2021 Ps. 10', 'Harian', ['basis' => 'orang+pemberi kerja+bulan kalender', 'shift_lewat_tengah_malam' => 'ikut tanggal mulai shift'], 'Dua penugasan di tanggal sama = 1 hari.'],
            ['DW 05', 'Batas 21 hari & 3 bulan berturut-turut', $pp35, 'PP 35/2021 Ps. 10 ayat (3)–(4)', 'Harian', ['batas_hari' => 21, 'bulan_berturut' => 3, 'peringatan_dini' => 18], '≥21 hari pada Sep, Okt, Nov → indikator PKWTT demi hukum.'],
            ['KON 10', 'Interval pengingat kontrak', null, 'Kebijakan internal', 'Semua', ['hari' => [90, 60, 30, 14, 7]], null],
            ['PAY 01', 'Iuran BPJS', null, 'Ketentuan BPJS (perlu verifikasi)', 'PKWT/PKWTT', config('persona_payroll.bpjs'), 'Gaji Rp6.000.000 → JHT karyawan Rp120.000.'],
            ['PAY 02', 'PPh 21 metode TER bulanan', $pp58, 'PP 58/2023', 'PKWT/PKWTT', ['kategori' => config('persona_payroll.ter_category'), 'catatan' => 'Masa Desember memakai perhitungan tahunan (belum diterapkan)'], 'Bruto Rp7.000.000 TK/0 (A) → 1,25%.'],
            ['PAY 03', 'Upah lembur', $pp35, 'PP 35/2021 Ps. 31', 'PKWT/PKWTT', ['pembagi' => 173, 'hari_kerja' => ['jam_1' => 1.5, 'jam_berikutnya' => 2]], null],
        ];
        foreach ($rules as [$code, $name, $reg, $src, $cat, $params, $ex]) {
            AppRule::create(['code' => $code, 'name' => $name, 'regulation_id' => $reg?->id, 'source_article' => $src, 'worker_category' => $cat, 'effective_from' => '2026-01-01',
                'version' => '2026.1', 'parameters' => $params, 'example' => $ex, 'status' => str_starts_with($code, 'PAY') ? 'uji' : 'aktif',
                'approved_by' => str_starts_with($code, 'PAY') ? null : 'HR & Legal (usulan)', 'approved_date' => str_starts_with($code, 'PAY') ? null : '2026-11-24']);
        }
        AppRule::create(['code' => 'DW 05', 'name' => 'Batas 21 hari & 3 bulan berturut-turut', 'regulation_id' => $pp35->id, 'source_article' => 'PP 35/2021 Ps. 10', 'worker_category' => 'Harian',
            'effective_from' => '2025-01-01', 'effective_to' => '2025-12-31', 'version' => '2025.1', 'parameters' => ['batas_hari' => 21, 'bulan_berturut' => 3], 'status' => 'nonaktif', 'approved_by' => 'HR', 'approved_date' => '2025-01-02']);
    }
}
