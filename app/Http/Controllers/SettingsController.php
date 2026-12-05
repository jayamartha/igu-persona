<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\Department;
use App\Models\ImportBatch;
use App\Models\Person;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\User;
use App\Services\Audit;
use App\Support\Tenant;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function index()
    {
        return view('settings.index', [
            'users' => User::with('department', 'person', 'employer')->when(Tenant::ids(), fn ($q, $ids) => $q->whereIn('employer_id', $ids))->orderBy('role')->get(),
            'ptChoices' => Tenant::choices(auth()->user()), 'departments' => Department::orderBy('name')->get(),
            'persons' => Person::whereDoesntHave('user')->orderBy('legal_name')->get(['id', 'legal_name']),
            'batches' => ImportBatch::latest()->get(), 'settings' => Setting::all(), 'shifts' => Shift::all(),
        ]);
    }

    public function storeUser(Request $r)
    {
        $d = $r->validate(['name' => 'required|string|max:100', 'email' => 'required|email|unique:users', 'role' => 'required|in:'.implode(',', array_keys(config('persona.roles'))),
            'department_id' => 'nullable|exists:departments,id', 'person_id' => 'nullable|exists:persons,id', 'password' => 'required|min:8',
            'employer_id' => 'nullable|exists:employers,id']);
        $me = $r->user();
        // Akun karyawan & HOD otomatis terikat ke PT personel/departemennya; akun lain mengikuti pilihan (kosong = tingkat grup).
        if (! empty($d['person_id'])) {
            $d['employer_id'] = Person::findOrFail($d['person_id'])->employer_id;
        } elseif (! empty($d['department_id']) && $d['role'] === 'hod') {
            $d['employer_id'] = Department::findOrFail($d['department_id'])->employer_id ?? ($d['employer_id'] ?? null);
        }
        if ($me->employer_id) {
            $d['employer_id'] = $me->employer_id; // admin PT hanya membuat akun untuk PT-nya
        }
        if (in_array($d['role'], ['personel', 'hod'], true) && empty($d['employer_id'])) {
            return back()->withInput()->with('err', 'Akun HOD dan karyawan harus terikat ke satu PT.');
        }
        $u = User::create($d);
        Audit::log('buat', $u, 'Membuat akun '.$u->email.' ('.$u->role.')');

        return back()->with('ok', 'Akun dibuat.');
    }

    public function toggleUser(User $user)
    {
        abort_if($user->id === auth()->id(), 422, 'Tidak dapat menonaktifkan akun sendiri.');
        $user->update(['is_active' => ! $user->is_active]);
        // sesi aktif pengguna dicabut; tautan berkas lama ikut tertolak karena otorisasi dicek setiap akses
        \DB::table('sessions')->where('user_id', $user->id)->delete();
        Audit::log('ubah', $user, ($user->is_active ? 'Mengaktifkan' : 'Menonaktifkan').' akun '.$user->email);

        return back()->with('ok', 'Status akun diperbarui. Penutupan akun tidak menghapus arsip.');
    }

    public function reminders(Request $r)
    {
        $days = collect(explode(',', $r->validate(['days' => 'required|string'])['days']))->map(fn ($d) => (int) trim($d))->filter()->sortDesc()->values()->all();
        Setting::updateOrCreate(['key' => 'reminder_days'], ['value' => $days]);
        Audit::log('ubah', null, 'Interval pengingat: H-'.implode(', H-', $days));

        return back()->with('ok', 'Interval pengingat disimpan.');
    }

    public function batch(ImportBatch $batch)
    {
        return view('settings.batch', ['b' => $batch->load('rows.person')]);
    }

    public function audit(Request $r)
    {
        $q = AuditEvent::with('user');
        if ($r->aksi) { $q->where('action', $r->aksi); }
        if ($r->q) { $q->where('description', 'like', "%{$r->q}%"); }

        return view('settings.audit', ['events' => $q->latest('created_at')->paginate(50)->withQueryString(), 'actions' => AuditEvent::distinct()->pluck('action')]);
    }
}
