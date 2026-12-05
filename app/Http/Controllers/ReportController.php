<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\AuditEvent;
use App\Models\Contract;
use App\Models\Finding;
use App\Models\Obligation;
use App\Models\Person;
use App\Models\Regulation;
use App\Services\Audit;
use App\Services\DwDayCounter;
use App\Support\Persona as P;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    const REPORTS = [
        'personel' => ['Daftar personel per tanggal', 'Personel aktif beserta kategori, jabatan dan kontrak berjalan.'],
        'kontrak-akhir' => ['Kontrak mendekati akhir', 'Kontrak berakhir dalam 180 hari dan yang tanggal akhirnya terlewati.'],
        'tanpa-scan' => ['Kontrak tanpa scan / bukti', 'Kontrak tanpa scan bertanda tangan atau bukti belum lengkap.'],
        'riwayat-kontrak' => ['Sejarah kontrak per orang', 'Seluruh kontrak, perpanjangan dan addendum per personel.'],
        'dw-hari' => ['Hari kerja daily worker per bulan', 'Hari aktual unik per orang & bulan (DW 04).'],
        'biaya-dw' => ['Biaya daily worker', 'Biaya upah harian per departemen & bulan dari penugasan terverifikasi.'],
        'kewajiban' => ['Kewajiban disetujui / belum dibayar', 'Kompensasi PKWT, THR dan hak lain beserta status.'],
        'kelengkapan' => ['Kelengkapan data personel', 'Persentase kelengkapan data pokok & dokumen wajib.'],
        'temuan' => ['Temuan kepatuhan', 'Temuan terbuka & tertutup beserta PIC dan tenggat.'],
        'peraturan' => ['Perubahan peraturan', 'Daftar peraturan, status telaah dan relasi perubahan.'],
        'log-unduh' => ['Log unduh / ekspor', 'Jejak audit pratinjau, unduhan dan ekspor berkas.'],
    ];

    public function index()
    {
        return view('reports.index', ['reports' => self::REPORTS]);
    }

    public static function csv(string $name, array $headers, $rows)
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers, ';');
            foreach ($rows as $r) { fputcsv($out, array_values((array) $r), ';'); }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function show(Request $r, string $key)
    {
        abort_unless(isset(self::REPORTS[$key]), 404);
        $today = P::today();
        [$headers, $rows] = match ($key) {
            'personel' => [['No. personel', 'Nama', 'Kategori', 'Departemen', 'Jabatan', 'Pemberi kerja', 'Tgl masuk', 'Akhir kontrak', 'Status'],
                Person::with('department', 'position', 'employer', 'currentContract')->whereIn('status', ['aktif', 'perlu_verifikasi'])->orderBy('legal_name')->get()
                    ->map(fn ($p) => [$p->employee_no, $p->legal_name, $p->category, $p->department?->name, $p->position?->name, $p->employer?->code, P::tgl($p->first_join_date), P::tgl($p->currentContract?->end_date), $p->status])],
            'kontrak-akhir' => [['Nomor', 'Nama', 'Jenis', 'Departemen', 'Mulai', 'Akhir', 'Sisa hari', 'Status bukti', 'Tindakan'],
                Contract::with('person.department')->active()->whereNotNull('end_date')->where('end_date', '<=', $today->addDays(180))->orderBy('end_date')->get()
                    ->map(fn ($c) => [$c->number, $c->person->legal_name, $c->type, $c->person->department?->name, P::tgl($c->start_date), P::tgl($c->end_date), $c->daysLeft(), P::label('evidence_status', $c->evidence_status), $c->next_action])],
            'tanpa-scan' => [['Nomor', 'Nama', 'Jenis', 'Periode', 'Status bukti', 'Pencatatan', 'Sumber'],
                Contract::with('person')->active()->where('evidence_status', '!=', 'lengkap')->orderBy('evidence_status', 'desc')->get()
                    ->map(fn ($c) => [$c->number ?? '-', $c->person->legal_name, $c->type, P::tgl($c->start_date).' – '.P::tgl($c->end_date), P::label('evidence_status', $c->evidence_status), $c->registration_status, $c->source])],
            'riwayat-kontrak' => [['Nama', 'Ke-', 'Nomor', 'Jenis', 'Mulai', 'Akhir', 'Status dokumen', 'Addendum', 'Penutupan'],
                Contract::with('person', 'amendments')->orderBy('person_id')->orderBy('start_date')->get()
                    ->map(fn ($c) => [$c->person->legal_name, $c->sequence, $c->number, $c->type, P::tgl($c->start_date), P::tgl($c->end_date), P::label('document_status', $c->document_status), $c->amendments->pluck('number')->implode(', '), $c->closure_status])],
            'dw-hari' => [['Nama', 'Pemberi kerja', 'Bulan', 'Hari aktual unik', 'Hari terjadwal', 'Jumlah penugasan', 'Status'],
                DwDayCounter::monthly()->sortKeys()->map(function ($v, $k) { [$pid, $eid, $ym] = explode('|', $k); $p = Person::find($pid);
                    return [$p->legal_name, $p->employer?->code, $ym, $v['actual'], $v['scheduled'], $v['assignments'], $v['actual'] >= 21 ? '≥21 hari' : 'aman']; })->values()],
            'biaya-dw' => [['Bulan', 'Departemen', 'Jumlah hari-orang', 'Total upah'],
                Assignment::with('department')->where('attendance_status', 'hadir')->get()->groupBy(fn ($a) => $a->work_date->format('Y-m').'|'.$a->department->name)->sortKeys()
                    ->map(fn ($g, $k) => [explode('|', $k)[0], explode('|', $k)[1], $g->count(), P::rupiah($g->sum('rate'))])->values()],
            'kewajiban' => [['Nama', 'Jenis', 'Periode', 'Estimasi', 'Disetujui', 'Dibayar', 'Status', 'Jatuh tempo'],
                Obligation::with('person')->orderBy('status')->get()->map(fn ($o) => [$o->person->legal_name, $o->kind, $o->period_label, P::rupiah($o->estimated_amount), P::rupiah($o->approved_amount), P::rupiah($o->paid_amount), $o->status, P::tgl($o->due_date)])],
            'kelengkapan' => [['Nama', 'Kategori', 'Kelengkapan %', 'Yang kurang'],
                Person::with('documents')->whereIn('status', ['aktif', 'perlu_verifikasi'])->get()->map(fn ($p) => [$p, $p->completeness()])->sortBy(fn ($x) => $x[1]['percent'])
                    ->map(fn ($x) => [$x[0]->legal_name, $x[0]->category, $x[1]['percent'], implode(', ', $x[1]['missing'])])->values()],
            'temuan' => [['Kode', 'Temuan', 'Aturan', 'Risiko', 'PIC', 'Tenggat', 'Status'],
                Finding::with('pic')->orderBy('status')->get()->map(fn ($f) => [$f->code, $f->title, $f->rule_code, $f->risk, $f->pic?->name, P::tgl($f->due_date), $f->status])],
            'peraturan' => [['Peraturan', 'Judul', 'Status', 'Berlaku', 'Relasi'],
                Regulation::with('outgoing.to')->orderByDesc('year')->get()->map(fn ($g) => [$g->label, $g->title, $g->status, P::tgl($g->effective_date), $g->outgoing->map(fn ($x) => $x->relation.' '.$x->to->label)->implode('; ')])],
            'log-unduh' => [['Waktu', 'Pengguna', 'Aksi', 'Keterangan', 'IP'],
                AuditEvent::with('user')->whereIn('action', ['unduh', 'pratinjau', 'ekspor', 'lihat_sensitif'])->latest('created_at')->take(500)->get()
                    ->map(fn ($a) => [$a->created_at->format('d/m/Y H:i'), $a->user?->name, $a->action, $a->description, $a->ip])],
        };
        if ($r->export === 'csv') {
            abort_unless($r->user()->canDo('laporan.ekspor'), 403, 'Ekspor massal memerlukan izin khusus.');
            Audit::log('ekspor', null, 'Ekspor laporan '.self::REPORTS[$key][0], ['baris' => count($rows)]);

            return self::csv("persona-{$key}-".$today->format('Ymd').'.csv', $headers, $rows);
        }
        Audit::log('lihat', null, 'Membuka laporan '.self::REPORTS[$key][0]);

        return view('reports.show', ['key' => $key, 'meta' => self::REPORTS[$key], 'headers' => $headers, 'rows' => $rows]);
    }
}
