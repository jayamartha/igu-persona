<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Employer;
use App\Models\Location;
use App\Models\Person;
use App\Services\Audit;
use App\Support\Tenant;
use Illuminate\Http\Request;

class OrganizationController extends Controller
{
    public function index()
    {
        $persons = Person::with('position', 'department')->whereIn('status', ['aktif', 'perlu_verifikasi'])->where('category', '!=', 'HARIAN')->get();
        $roots = $persons->filter(fn ($p) => ! $p->supervisor_id || ! $persons->contains('id', $p->supervisor_id));

        return view('organization', [
            'employers' => Employer::withCount('persons')->when(Tenant::ids(), fn ($q, $ids) => $q->whereIn('id', $ids))->orderBy('is_vendor')->orderBy('name')->get(),
            'ptChoices' => Tenant::choices(auth()->user()), 'allEmployers' => Employer::orderBy('name')->get(),
            'departments' => Department::withCount(['persons' => fn ($q) => $q->whereIn('status', ['aktif', 'perlu_verifikasi'])])->with('positions', 'head', 'employer')->orderBy('employer_id')->orderBy('name')->get(),
            'locations' => Location::all(), 'persons' => $persons, 'roots' => $roots->sortByDesc(fn ($p) => $persons->where('supervisor_id', $p->id)->count()),
        ]);
    }

    /** Lokasi kerja & geofence absen GPS. */
    public function storeLocation(Request $r)
    {
        $l = Location::create($this->locationData($r) + ['employer_id' => $this->ptFor($r)]);
        Audit::log('buat', $l, 'Menambah lokasi kerja '.$l->name);

        return back()->with('ok', "Lokasi {$l->name} ditambahkan.");
    }

    public function updateLocation(Request $r, Location $location)
    {
        $location->update($this->locationData($r) + ['employer_id' => $this->ptFor($r, $location->employer_id)]);
        Audit::log('ubah', $location, 'Mengubah lokasi & geofence '.$location->name);

        return back()->with('ok', "Lokasi {$location->name} diperbarui. Absen berikutnya memakai pengaturan baru.");
    }

    private function locationData(Request $r): array
    {
        return $r->validate([
            'name' => 'required|string|max:120',
            'address' => 'nullable|string|max:255',
            'latitude' => 'nullable|required_with:longitude|numeric|between:-90,90',
            'longitude' => 'nullable|required_with:latitude|numeric|between:-180,180',
            'radius_m' => 'required|integer|min:20|max:5000',
        ], [], ['name' => 'nama lokasi', 'radius_m' => 'radius']);
    }

    /** PT pemilik lokasi: dari isian form, dibatasi PT yang boleh diakses pengguna. */
    private function ptFor(Request $r, ?int $current = null): ?int
    {
        $id = $r->filled('employer_id') ? (int) $r->input('employer_id') : (Tenant::current()?->id ?? $current);
        abort_unless($id === null ? auth()->user()->employer_id === null : Tenant::choices(auth()->user())->contains('id', $id), 403, 'PT tidak dapat dipilih.');

        return $id;
    }

    /** Unit usaha / PT dalam grup, serta PT penyedia tenaga. Hanya pengguna tingkat grup yang menambah PT baru. */
    public function storeEmployer(Request $r)
    {
        abort_if(auth()->user()->employer_id, 403, 'Hanya pengguna tingkat grup yang dapat menambah PT.');
        $e = Employer::create($this->employerData($r));
        Audit::log('buat', $e, 'Menambah PT '.$e->name);

        return back()->with('ok', "PT {$e->name} ditambahkan. Lanjutkan dengan menambah lokasi kerja dan departemennya.");
    }

    public function updateEmployer(Request $r, Employer $employer)
    {
        abort_unless(Tenant::allows($employer->id) || auth()->user()->employer_id === null, 403);
        $employer->update($this->employerData($r, $employer));
        Audit::log('ubah', $employer, 'Mengubah data PT '.$employer->name);

        return back()->with('ok', "Data {$employer->name} diperbarui.");
    }

    private function employerData(Request $r, ?Employer $e = null): array
    {
        $d = $r->validate([
            'code' => 'required|alpha_dash|max:20|unique:employers,code'.($e ? ','.$e->id : ''),
            'name' => 'required|string|max:150',
            'short_name' => 'nullable|string|max:60',
            'legal_form' => 'nullable|string|max:30',
            'is_vendor' => 'nullable|boolean',
            'host_employer_id' => 'nullable|exists:employers,id',
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:80',
            'signatory' => 'nullable|string|max:120',
            'employee_prefix' => 'nullable|alpha_dash|max:20',
            'contract_code' => 'nullable|string|max:40',
            'jkk_rate' => 'nullable|numeric|between:0.1,5',
            'umk' => 'nullable|integer|min:0',
            'npwp' => 'nullable|string|max:30',
            'bpjs_tk_no' => 'nullable|string|max:40',
            'bpjs_kes_no' => 'nullable|string|max:40',
            'is_active' => 'nullable|boolean',
        ], [], ['code' => 'kode PT', 'name' => 'nama PT', 'jkk_rate' => 'tarif JKK', 'umk' => 'UMK', 'host_employer_id' => 'PT yang dilayani']);
        $d['code'] = strtoupper($d['code']);
        $d['is_vendor'] = (bool) ($d['is_vendor'] ?? false);
        $d['is_active'] = $r->has('is_active') ? (bool) $d['is_active'] : ($e?->is_active ?? true);
        if ($e && ($d['host_employer_id'] ?? null) == $e->id) {
            $d['host_employer_id'] = null;
        }

        return $d;
    }

    /** Pilihan PT aktif untuk pengguna tingkat grup (0 = semua PT). */
    public function switchPt(Request $r)
    {
        $u = $r->user();
        abort_if($u->employer_id, 403, 'Akun Anda terikat ke satu PT.');
        $id = (int) $r->input('pt', 0);
        abort_unless($id === 0 || Tenant::choices($u)->contains('id', $id), 404);
        $r->session()->put('persona.pt', $id);

        return back();
    }
}
