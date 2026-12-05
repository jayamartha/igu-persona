<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Employer;
use App\Models\Employment;
use App\Models\LeaveBalance;
use App\Models\Location;
use App\Models\Person;
use App\Models\Placement;
use App\Models\Position;
use App\Services\Audit;
use App\Services\DwDayCounter;
use Illuminate\Http\Request;

class PersonController extends Controller
{
    public function index(Request $r)
    {
        $u = $r->user();
        $q = Person::with(['department', 'position', 'employer', 'currentContract'])->visibleTo($u);
        if ($s = $r->q) {
            $q->where(fn ($w) => $w->where('legal_name', 'like', "%$s%")->orWhere('display_name', 'like', "%$s%")->orWhere('employee_no', 'like', "%$s%")
                ->orWhere('alias_names', 'like', "%$s%")->orWhereHas('position', fn ($p) => $p->where('name', 'like', "%$s%")));
        }
        if ($r->kategori) { $q->where('category', $r->kategori); }
        if ($r->departemen) { $q->where('department_id', $r->departemen); }
        if ($r->status) { $q->where('status', $r->status); } else { $q->whereIn('status', ['aktif', 'perlu_verifikasi']); }
        if ($r->sumber) { $q->where('source', $r->sumber); }
        $persons = $q->orderBy('category')->orderBy('legal_name')->paginate(25)->withQueryString();

        return view('persons.index', [
            'persons' => $persons, 'departments' => Department::orderBy('name')->get(),
            'counts' => Person::visibleTo($u)->whereIn('status', ['aktif', 'perlu_verifikasi'])->selectRaw('category, count(*) n')->groupBy('category')->pluck('n', 'category'),
        ]);
    }

    public function show(Request $r, Person $person)
    {
        abort_unless(Person::visibleTo($r->user())->whereKey($person->id)->exists(), 403, 'Personel di luar cakupan akses Anda.');
        $person->load(['department', 'position', 'employer', 'supervisor', 'location', 'employments.employer', 'placements.department', 'placements.position',
            'trainingParticipations.training', 'contracts.documents.latestVersion', 'contracts.amendments', 'documents.latestVersion', 'payTerms', 'obligations', 'findings', 'assets', 'letters.template',
            'leaveBalances.leaveType', 'leaveRequests.leaveType', 'checklists.items', 'reimbursements', 'components.component', 'subordinates']);
        Audit::log('lihat', $person, 'Membuka profil '.$person->legal_name);
        $dw = $person->category === 'HARIAN' ? DwDayCounter::personSummary($person->id) : null;

        return view('persons.show', [
            'p' => $person, 'dw' => $dw,
            'assignments' => $person->assignments()->with('department')->take(40)->get(),
            'attendances' => $person->attendances()->with('shift')->take(31)->get(),
            'payslips' => $person->payslips()->with('run')->take(12)->get(),
            'payments' => $person->payments()->take(12)->get(),
            'audit' => \App\Models\AuditEvent::with('user')->where('subject_type', Person::class)->where('subject_id', $person->id)->latest('created_at')->take(15)->get(),
            'departments' => Department::orderBy('name')->get(), 'positions' => Position::orderBy('name')->get(),
            'supervisors' => Person::where('category', '!=', 'HARIAN')->orderBy('legal_name')->get(['id', 'legal_name']),
        ]);
    }

    protected function formData(): array
    {
        return [
            'departments' => Department::orderBy('name')->get(), 'positions' => Position::with('department')->orderBy('name')->get(),
            'employers' => Employer::when(\App\Support\Tenant::ids(), fn ($q, $ids) => $q->whereIn('id', $ids))->where('is_active', true)->orderBy('name')->get(), 'locations' => Location::all(),
            'supervisors' => Person::where('category', '!=', 'HARIAN')->orderBy('legal_name')->get(['id', 'legal_name']),
        ];
    }

    public function create() { return view('persons.form', $this->formData() + ['p' => new Person(['category' => 'PKWT', 'status' => 'aktif'])]); }

    public function edit(Person $person) { return view('persons.form', $this->formData() + ['p' => $person]); }

    protected function rules(): array
    {
        return [
            'legal_name' => 'required|string|max:150', 'display_name' => 'nullable|string|max:100', 'category' => 'required|in:'.implode(',', array_keys(config('persona.categories'))),
            'status' => 'required|in:aktif,nonaktif,perlu_verifikasi', 'nik' => 'nullable|digits:16', 'gender' => 'nullable|in:L,P', 'birth_place' => 'nullable|string|max:80',
            'birth_date' => 'nullable|date', 'phone' => 'nullable|string|max:30', 'email' => 'nullable|email', 'address' => 'nullable|string|max:500', 'domicile_address' => 'nullable|string|max:500',
            'emergency_name' => 'nullable|string|max:100', 'emergency_phone' => 'nullable|string|max:30', 'emergency_relation' => 'nullable|string|max:50',
            'first_join_date' => 'nullable|date', 'department_id' => 'nullable|exists:departments,id', 'position_id' => 'nullable|exists:positions,id',
            'employer_id' => 'required|exists:employers,id', 'supervisor_id' => 'nullable|exists:persons,id', 'location_id' => 'nullable|exists:locations,id',
            'bank_name' => 'nullable|string|max:50', 'bank_account' => 'nullable|string|max:30', 'npwp' => 'nullable|string|max:30',
            'bpjs_tk_no' => 'nullable|string|max:30', 'bpjs_kes_no' => 'nullable|string|max:30', 'ptkp_status' => 'nullable|in:TK/0,TK/1,TK/2,TK/3,K/0,K/1,K/2,K/3',
            'religion' => 'nullable|string|max:20', 'skills' => 'nullable|string|max:255', 'availability' => 'nullable|in:tersedia,terbatas,tidak_tersedia',
        ];
    }

    protected function fill(Person $p, array $data): void
    {
        foreach (['nik', 'bank_account', 'npwp'] as $f) {
            if (empty($data[$f])) { unset($data[$f]); }
        }
        if (! empty($data['nik'])) { $data['nik_last4'] = substr($data['nik'], -4); }
        $p->fill($data);
    }

    public function store(Request $r)
    {
        $data = $r->validate($this->rules());
        $p = new Person;
        $this->fill($p, $data);
        $emp = \App\Models\Employer::find($p->employer_id);
        $prefix = ($emp?->employee_prefix ?: ($emp?->code ?: 'P')).($data['category'] === 'HARIAN' ? '-D' : '-P');
        $p->employee_no = $prefix.str_pad(Person::withoutGlobalScopes()->where('employee_no', 'like', $prefix.'%')->count() + 1, 4, '0', STR_PAD_LEFT);
        while (Person::withoutGlobalScopes()->where('employee_no', $p->employee_no)->exists()) {
            $p->employee_no = ++$p->employee_no; // naikkan bila nomor sudah terpakai
        }
        $p->source = 'manual';
        $p->save();
        $e = Employment::create(['person_id' => $p->id, 'employer_id' => $p->employer_id, 'type' => $p->category, 'start_date' => $p->first_join_date, 'status' => 'aktif', 'basis' => 'Input manual HR']);
        Placement::create(['person_id' => $p->id, 'employment_id' => $e->id, 'department_id' => $p->department_id, 'position_id' => $p->position_id, 'supervisor_id' => $p->supervisor_id, 'location_id' => $p->location_id, 'effective_date' => $p->first_join_date, 'movement' => 'penempatan_awal']);
        Audit::log('buat', $p, 'Menambah personel '.$p->legal_name);

        return redirect()->route('personel.show', $p)->with('ok', 'Personel ditambahkan dengan nomor '.$p->employee_no.'.');
    }

    public function update(Request $r, Person $person)
    {
        $data = $r->validate($this->rules());
        $before = $person->only(array_keys($data));
        $this->fill($person, $data);
        $changed = array_keys($person->getDirty());
        $person->save();
        Audit::log('ubah', $person, 'Mengubah data personel', ['kolom' => array_values(array_diff($changed, ['nik', 'bank_account', 'npwp'])) + (array_intersect($changed, ['nik', 'bank_account', 'npwp']) ? ['data terenkripsi'] : [])]);

        return redirect()->route('personel.show', $person)->with('ok', 'Data personel diperbarui.');
    }

    /** Mutasi/promosi: riwayat penempatan baru, nilai lama tidak ditimpa. */
    public function placement(Request $r, Person $person)
    {
        $d = $r->validate(['department_id' => 'required|exists:departments,id', 'position_id' => 'required|exists:positions,id', 'supervisor_id' => 'nullable|exists:persons,id',
            'effective_date' => 'required|date', 'movement' => 'required|in:mutasi,promosi,demosi,koreksi', 'notes' => 'nullable|string|max:255']);
        Placement::create($d + ['person_id' => $person->id, 'employment_id' => $person->employments->first()?->id]);
        $person->update(['department_id' => $d['department_id'], 'position_id' => $d['position_id'], 'supervisor_id' => $d['supervisor_id'] ?? $person->supervisor_id]);
        Audit::log('ubah', $person, ucfirst($d['movement']).' personel efektif '.$d['effective_date']);

        return back()->with('ok', 'Riwayat penempatan ditambahkan.');
    }

    public function revealNik(Person $person)
    {
        Audit::log('lihat_sensitif', $person, 'Membuka NIK/rekening/NPWP terenkripsi');

        return back()->with('reveal', ['nik' => $person->nik, 'bank' => $person->bank_account, 'npwp' => $person->npwp]);
    }
}
