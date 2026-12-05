<?php

namespace App\Http\Controllers;

use App\Models\Amendment;
use App\Models\Contract;
use App\Models\Department;
use App\Models\Employer;
use App\Models\Employment;
use App\Models\Obligation;
use App\Models\Person;
use App\Models\User;
use App\Services\ApprovalService;
use App\Services\Audit;
use App\Support\Persona;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class ContractController extends Controller
{
    public function index(Request $r)
    {
        $today = Persona::today();
        $q = Contract::with(['person.department', 'employer', 'reviewer', 'documents'])->visibleTo($r->user());
        if (! $r->filled('semua')) { $q->whereNotIn('document_status', ['digantikan', 'dibatalkan']); }
        if ($r->q) { $q->where(fn ($w) => $w->where('number', 'like', "%{$r->q}%")->orWhereHas('person', fn ($p) => $p->where('legal_name', 'like', "%{$r->q}%"))); }
        if ($r->jenis) { $q->where('type', $r->jenis); }
        if ($r->departemen) { $q->whereHas('person', fn ($p) => $p->where('department_id', $r->departemen)); }
        if ($r->akhir) { $q->whereNull('closure_status')->whereBetween('end_date', [$today, $today->addDays((int) $r->akhir)]); }
        if ($r->waktu === 'terlewati') { $q->whereNull('closure_status')->where('end_date', '<', $today); }
        if ($r->bukti) { $q->where('evidence_status', $r->bukti); }
        if ($r->dokumen) { $q->where('document_status', $r->dokumen); }
        if ($r->pencatatan === 'belum') { $q->where('type', 'PKWT')->where('registration_status', 'belum'); }
        $sort = $r->urut === 'nama' ? 'start_date' : 'end_date';
        $contracts = $q->orderByRaw('end_date is null')->orderBy($sort)->paginate(30)->withQueryString();

        $base = Contract::visibleTo($r->user())->active();

        return view('contracts.index', [
            'contracts' => $contracts, 'departments' => Department::orderBy('name')->get(),
            'stats' => [
                'aktif' => (clone $base)->count(),
                '30' => (clone $base)->whereBetween('end_date', [$today, $today->addDays(30)])->count(),
                '90' => (clone $base)->whereBetween('end_date', [$today, $today->addDays(90)])->count(),
                'lewat' => (clone $base)->where('end_date', '<', $today)->count(),
                'scan' => (clone $base)->where('evidence_status', 'tanpa_scan')->count(),
                'ttd' => (clone $base)->where('document_status', 'menunggu_ttd')->count(),
            ],
        ]);
    }

    public function show(Request $r, Contract $contract)
    {
        abort_unless(Contract::visibleTo($r->user())->whereKey($contract->id)->exists(), 403);
        $contract->load(['person.department', 'employer', 'parent', 'renewals', 'amendments.documents.latestVersion', 'documents.versions.uploader', 'reminders', 'obligations',
            'approvals.steps.approver', 'approvals.requester', 'findings', 'reviewer']);
        Audit::log('lihat', $contract, 'Membuka kontrak '.($contract->number ?? '#'.$contract->id));
        // rantai kontrak (induk → perpanjangan)
        $chain = Contract::where('person_id', $contract->person_id)->orderBy('start_date')->get();

        return view('contracts.show', [
            'c' => $contract, 'chain' => $chain,
            'audit' => \App\Models\AuditEvent::with('user')->where(fn ($q) => $q->where('subject_type', Contract::class)->where('subject_id', $contract->id))
                ->orWhere(fn ($q) => $q->where('subject_type', \App\Models\Document::class)->whereIn('subject_id', $contract->documents->pluck('id')))->latest('created_at')->take(30)->get(),
            'reviewers' => User::whereIn('role', ['hr', 'legal'])->get(),
            'pkwtYears' => $this->pkwtYears($contract->person),
        ]);
    }

    protected function pkwtYears(Person $p): float
    {
        $days = Contract::where('person_id', $p->id)->where('type', 'PKWT')->whereNotIn('document_status', ['dibatalkan'])
            ->whereNotNull('start_date')->get()->sum(fn ($c) => $c->start_date->diffInDays($c->end_date ?? Persona::today()) + 1);

        return round($days / 365.25, 1);
    }

    public function create(Request $r)
    {
        $parent = $r->parent ? Contract::with('person')->findOrFail($r->parent) : null;
        $person = $parent?->person ?? ($r->person ? Person::find($r->person) : null);

        return view('contracts.form', [
            'parent' => $parent, 'person' => $person,
            'persons' => Person::whereIn('status', ['aktif', 'perlu_verifikasi'])->orderBy('legal_name')->get(['id', 'legal_name', 'employee_no', 'category']),
            'employers' => \App\Support\Tenant::employerOptions(), 'departments' => Department::orderBy('name')->get(),
            'pkwtYears' => $person ? $this->pkwtYears($person) : null,
        ]);
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'person_id' => 'required|exists:persons,id', 'employer_id' => 'required|exists:employers,id', 'type' => 'required|in:PKWT,PKWTT,HARIAN,MAGANG,VENDOR',
            'number' => 'nullable|string|max:80', 'job_title' => 'required|string|max:120', 'department_id' => 'nullable|exists:departments,id',
            'drafted_date' => 'nullable|date', 'start_date' => 'required|date', 'end_date' => 'nullable|date|after:start_date',
            'completion_basis' => 'nullable|string|max:255', 'has_probation_clause' => 'nullable|boolean', 'wage_min' => 'nullable|integer', 'wage_max' => 'nullable|integer',
            'parent_contract_id' => 'nullable|exists:contracts,id', 'reason' => 'nullable|string|max:255',
        ]);
        // PAT 02: tolak masa percobaan untuk PKWT
        if ($d['type'] === 'PKWT' && ! empty($d['has_probation_clause'])) {
            return back()->withInput()->with('err', 'PAT 02: PKWT tidak boleh memuat klausul masa percobaan (PP 35/2021 Pasal 12).');
        }
        // PAT 05: PKWT wajib tanggal akhir (atau dasar selesai pekerjaan); PKWTT tidak dipaksa tanggal akhir
        if ($d['type'] === 'PKWT' && empty($d['end_date']) && empty($d['completion_basis'])) {
            return back()->withInput()->with('err', 'PKWT wajib memiliki tanggal akhir atau dasar selesainya pekerjaan.');
        }
        if ($d['type'] === 'PKWTT') { $d['end_date'] = null; }
        $person = Person::findOrFail($d['person_id']);
        $warn = null;
        if ($d['type'] === 'PKWT' && ! empty($d['end_date'])) {
            $years = $this->pkwtYears($person) + CarbonImmutable::parse($d['start_date'])->diffInDays($d['end_date']) / 365.25;
            if ($years > 5) {
                $warn = 'PAT 01: total rangkaian PKWT menjadi ± '.number_format($years, 1, ',', '.').' tahun (> 5 tahun, Putusan MK 168/PUU-XXI/2023). Kontrak disimpan sebagai draf dan memerlukan telaah Legal.';
            }
        }
        $parent = ! empty($d['parent_contract_id']) ? Contract::find($d['parent_contract_id']) : null;
        $employment = Employment::where('person_id', $person->id)->latest('start_date')->first();
        if (! $employment || $employment->type !== $d['type']) {
            $employment = Employment::create(['person_id' => $person->id, 'employer_id' => $d['employer_id'], 'type' => $d['type'], 'start_date' => $d['start_date'], 'end_date' => $d['end_date'] ?? null,
                'status' => 'aktif', 'basis' => 'Kontrak baru', 'change_reason' => $d['reason'] ?? null]);
        } else {
            $employment->update(['end_date' => $d['end_date'] ?? null]);
        }
        $emp = \App\Models\Employer::find($d['employer_id']);
        abort_unless(\App\Support\Tenant::allows($emp?->id), 403, 'PT tidak dapat dipilih.');
        $seqNo = Contract::withoutGlobalScopes()->where('employer_id', $d['employer_id'])->whereYear('created_at', now()->year)->count() + 1;
        $start = CarbonImmutable::parse($d['start_date']);
        $c = Contract::create(collect($d)->except('reason')->all() + [
            'number' => ($d['number'] ?? null) ?: sprintf('%d/KK/%s/%s/%d', $seqNo, $emp?->contract_code ?: 'GM-'.$emp?->code, Persona::roman($start->month), $start->year),
            'employment_id' => $employment->id, 'drafted_date' => $d['drafted_date'] ?? Persona::today(), 'effective_date' => $d['start_date'],
            'document_status' => 'draf', 'evidence_status' => 'tanpa_scan', 'registration_status' => $d['type'] === 'PKWT' ? 'belum' : 'tidak_wajib',
            'registration_due' => $d['type'] === 'PKWT' ? $start->addDays(3) : null,
            'sequence' => $parent ? $parent->sequence + 1 : 1, 'created_by' => auth()->id(), 'source' => 'manual', 'rule_version' => 'PAT-2026.1',
            'next_action' => 'Ajukan persetujuan', 'verification_notes' => $warn,
        ]);
        if ($parent) {
            $parent->update(['closure_status' => 'diperpanjang', 'next_action' => null]);
        }
        $person->update(['category' => $d['type'] === 'HARIAN' ? 'HARIAN' : $d['type']]);
        $this->estimateCompensation($c);
        Audit::log('buat', $c, ($parent ? 'Perpanjangan' : 'Kontrak baru').' '.$c->number);

        return redirect()->route('kontrak.show', $c)->with($warn ? 'err' : 'ok', $warn ?? 'Draf kontrak dibuat. Ajukan persetujuan untuk melanjutkan.');
    }

    /** PAT 04: estimasi kompensasi akhir PKWT (masa kerja bulan/12 × upah sebulan). Diverifikasi HR & Finance. */
    public function estimateCompensation(Contract $c): void
    {
        if ($c->type !== 'PKWT' || ! $c->end_date) { return; }
        $wage = \App\Models\EmployeeComponent::where('person_id', $c->person_id)->whereHas('component', fn ($q) => $q->where('bpjs_base', true))->sum('amount');
        $months = round($c->start_date->diffInDays($c->end_date->addDay()) / 30.4375, 1);
        Obligation::updateOrCreate(['contract_id' => $c->id, 'kind' => 'kompensasi_pkwt'], [
            'person_id' => $c->person_id, 'period_label' => 'Akhir PKWT '.$c->end_date->format('d/m/Y'),
            'estimated_amount' => $wage ? (int) round($months / 12 * $wage) : null, 'due_date' => $c->end_date, 'status' => 'estimasi',
            'basis' => 'PP 35/2021 Pasal 15–16', 'rule_version' => 'PAT 04 v2026.1',
            'calculation' => $wage ? "{$months} bulan / 12 × ".Persona::rupiah($wage) : 'Komponen upah belum diinput', 'source' => $c->source,
        ]);
    }

    public function submit(Contract $contract)
    {
        abort_if($contract->approvals()->where('status', 'menunggu')->exists(), 422, 'Sudah ada pengajuan berjalan.');
        $type = $contract->parent_contract_id ? 'perpanjangan' : 'kontrak_baru';
        ApprovalService::open($type, $contract, ucfirst(str_replace('_', ' ', $type)).' '.$contract->person->legal_name.' ('.$contract->number.')', [
            'nomor' => $contract->number, 'jenis' => $contract->type, 'jabatan' => $contract->job_title,
            'mulai' => $contract->start_date?->toDateString(), 'akhir' => $contract->end_date?->toDateString(), 'versi_aturan' => $contract->rule_version,
        ]);
        $contract->update(['document_status' => 'diperiksa', 'next_action' => 'Menunggu persetujuan']);
        Audit::log('ajukan', $contract, 'Mengajukan persetujuan kontrak');

        return back()->with('ok', 'Pengajuan persetujuan dibuat (HOD → Legal → pejabat berwenang). Snapshot isi kontrak disimpan.');
    }

    public function status(Request $r, Contract $contract)
    {
        $d = $r->validate(['document_status' => 'required|in:'.implode(',', array_keys(config('persona.document_status'))), 'reason' => 'nullable|string|max:255',
            'registration_status' => 'nullable|in:belum,tidak_wajib,tercatat', 'registration_ref' => 'nullable|string|max:100', 'reviewer_id' => 'nullable|exists:users,id', 'next_action' => 'nullable|string|max:255']);
        if ($d['document_status'] === 'dibatalkan' && empty($d['reason'])) {
            return back()->with('err', 'Pembatalan wajib disertai alasan.');
        }
        $old = $contract->document_status;
        $contract->update(array_filter($d, fn ($v) => $v !== null && $v !== '') + ($d['document_status'] === 'dibatalkan' ? ['verification_notes' => 'Dibatalkan: '.$d['reason']] : []));
        Audit::log('ubah', $contract, "Status dokumen {$old} → {$contract->document_status}".(! empty($d['reason']) ? ' ('.$d['reason'].')' : ''));

        return back()->with('ok', 'Status kontrak diperbarui.');
    }

    public function amendment(Request $r, Contract $contract)
    {
        $d = $r->validate(['number' => 'required|string|max:80', 'effective_date' => 'required|date', 'signed_date' => 'nullable|date', 'changed_clauses' => 'required|string|max:255', 'description' => 'nullable|string|max:1000']);
        $a = $contract->amendments()->create($d + ['document_status' => 'bertanda_tangan']);
        Audit::log('buat', $contract, 'Addendum '.$a->number.' efektif '.$a->effective_date->format('d/m/Y'));

        return back()->with('ok', 'Addendum ditambahkan dan tertaut ke kontrak induk.');
    }

    /** PAT 06: kontrak berakhir → tindak lanjut tercatat; tidak menerbitkan PHK otomatis. */
    public function close(Request $r, Contract $contract)
    {
        $d = $r->validate(['closure_status' => 'required|in:berakhir,selesai_tindak_lanjut', 'note' => 'required|string|max:500']);
        $contract->update(['closure_status' => $d['closure_status'], 'next_action' => null, 'verification_notes' => trim($contract->verification_notes."\nPenutupan: ".$d['note'])]);
        $contract->findings()->where('rule_code', 'PAT 06')->update(['status' => 'ditutup', 'closed_by' => auth()->id(), 'closed_at' => now(), 'follow_up' => $d['note']]);
        Audit::log('ubah', $contract, 'Penutupan kontrak: '.$d['note']);

        return back()->with('ok', 'Tindak lanjut akhir kontrak dicatat.');
    }

    public function archive(Request $r, Contract $contract)
    {
        $d = $r->validate(['archive_building' => 'nullable|string|max:100', 'archive_room' => 'nullable|string|max:100', 'archive_cabinet' => 'nullable|string|max:100', 'archive_folder' => 'nullable|string|max:100', 'archive_custodian' => 'nullable|string|max:100']);
        $contract->update($d);
        Audit::log('ubah', $contract, 'Memperbarui lokasi arsip fisik');

        return back()->with('ok', 'Lokasi arsip fisik diperbarui.');
    }
}
