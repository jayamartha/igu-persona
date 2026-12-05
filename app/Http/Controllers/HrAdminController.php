<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Asset;
use App\Models\Checklist;
use App\Models\ChecklistItem;
use App\Models\ChecklistTemplate;
use App\Models\Department;
use App\Models\Letter;
use App\Models\LetterTemplate;
use App\Models\Person;
use App\Models\Reimbursement;
use App\Services\Audit;
use App\Support\Persona;
use Illuminate\Http\Request;

class HrAdminController extends Controller
{
    public function announcements()
    {
        return view('hr.announcements', ['items' => Announcement::with('department', 'creator')->orderByDesc('pinned')->latest('publish_date')->get(), 'departments' => Department::orderBy('name')->get()]);
    }

    public function storeAnnouncement(Request $r)
    {
        $d = $r->validate(['title' => 'required|string|max:150', 'body' => 'required|string|max:3000', 'department_id' => 'nullable|exists:departments,id', 'pinned' => 'nullable|boolean', 'expire_date' => 'nullable|date']);
        $a = Announcement::create($d + ['publish_date' => Persona::today(), 'created_by' => auth()->id(), 'pinned' => $r->boolean('pinned')]);
        Audit::log('buat', $a, 'Pengumuman: '.$a->title);

        return back()->with('ok', 'Pengumuman diterbitkan ke beranda & aplikasi ponsel karyawan.');
    }

    public function assets()
    {
        return view('hr.assets', ['assets' => Asset::with('person', 'histories.person')->orderBy('category')->orderBy('code')->get(),
            'persons' => Person::whereIn('status', ['aktif', 'perlu_verifikasi'])->orderBy('legal_name')->get(['id', 'legal_name'])]);
    }

    public function storeAsset(Request $r)
    {
        $d = $r->validate(['code' => 'required|string|max:30|unique:assets', 'name' => 'required|string|max:120', 'category' => 'required|string|max:30', 'serial_no' => 'nullable|string|max:60']);
        $a = Asset::create($d);
        Audit::log('buat', $a, 'Aset baru '.$a->code);

        return back()->with('ok', 'Aset ditambahkan.');
    }

    public function moveAsset(Request $r, Asset $asset)
    {
        $d = $r->validate(['person_id' => 'nullable|exists:persons,id', 'notes' => 'nullable|string|max:200']);
        if ($asset->person_id) {
            $asset->histories()->create(['person_id' => $asset->person_id, 'action' => 'dikembalikan', 'date' => Persona::today(), 'notes' => $d['notes'] ?? null]);
        }
        if (! empty($d['person_id'])) {
            $asset->histories()->create(['person_id' => $d['person_id'], 'action' => 'diserahkan', 'date' => Persona::today(), 'notes' => $d['notes'] ?? null]);
        }
        $asset->update(['person_id' => $d['person_id'] ?? null, 'assigned_date' => ! empty($d['person_id']) ? Persona::today() : null, 'returned_date' => empty($d['person_id']) ? Persona::today() : null]);
        Audit::log('ubah', $asset, 'Serah terima aset '.$asset->code);

        return back()->with('ok', 'Serah terima aset dicatat.');
    }

    public function letters(Request $r)
    {
        return view('hr.letters', ['letters' => Letter::with('template', 'person', 'creator')->latest('issued_date')->latest('id')->get(), 'templates' => LetterTemplate::all(),
            'persons' => Person::whereIn('status', ['aktif', 'perlu_verifikasi'])->orderBy('legal_name')->get(['id', 'legal_name']), 'selected' => $r->person]);
    }

    public static function render(LetterTemplate $t, Person $p, string $purpose): string
    {
        $c = $p->currentContract;
        $e = $p->employer;

        return strtr($t->body, [
            '{{perusahaan}}' => $e?->name ?? '-', '{{kota}}' => $e?->city ?: 'Bandung',
            '{{nama}}' => $p->legal_name, '{{nomor}}' => $p->employee_no, '{{jabatan}}' => $p->position?->name ?? '-', '{{departemen}}' => $p->department?->name ?? '-',
            '{{tanggal_masuk}}' => Persona::tgl($p->first_join_date, 'd F Y'), '{{akhir_kontrak}}' => Persona::tgl($c?->end_date, 'd F Y'),
            '{{keperluan}}' => $purpose, '{{tanggal}}' => Persona::tgl(Persona::today(), 'd F Y'),
        ]);
    }

    /** Nomor urut surat per template, per PT, per tahun. */
    public static function nextSequence(LetterTemplate $t, Person $p, int $year): int
    {
        return (int) Letter::withoutGlobalScopes()->where('letter_template_id', $t->id)->whereYear('issued_date', $year)
            ->whereIn('person_id', Person::withoutGlobalScopes()->where('employer_id', $p->employer_id)->select('id'))->max('sequence') + 1;
    }

    public static function number(LetterTemplate $t, Person $p, int $seq, $date): string
    {
        return strtr($t->number_format, ['{seq}' => str_pad($seq, 3, '0', STR_PAD_LEFT), '{pt}' => $p->employer?->code ?? 'PT',
            '{roman}' => Persona::roman($date->month), '{year}' => $date->year]);
    }

    public function storeLetter(Request $r)
    {
        $d = $r->validate(['letter_template_id' => 'required|exists:letter_templates,id', 'person_id' => 'required|exists:persons,id', 'purpose' => 'nullable|string|max:150']);
        $t = LetterTemplate::find($d['letter_template_id']);
        $p = Person::with('position', 'department', 'currentContract')->find($d['person_id']);
        $today = Persona::today();
        $seq = self::nextSequence($t, $p, $today->year);
        $number = self::number($t, $p, $seq, $today);
        $l = Letter::create(['letter_template_id' => $t->id, 'person_id' => $p->id, 'number' => $number, 'sequence' => $seq, 'issued_date' => $today,
            'rendered_body' => self::render($t, $p, $d['purpose'] ?? '-'), 'purpose' => $d['purpose'] ?? null, 'created_by' => auth()->id()]);
        Audit::log('buat', $l, 'Menerbitkan '.$t->name.' '.$number);

        return redirect()->route('surat.show', $l)->with('ok', 'Surat diterbitkan dengan nomor otomatis '.$number.'.');
    }

    public function showLetter(Letter $letter)
    {
        return view('hr.letter', ['l' => $letter->load('template', 'person')]);
    }

    public function checklists()
    {
        return view('hr.checklists', ['lists' => Checklist::with('person.department', 'items')->orderBy('status')->orderBy('target_date')->get(),
            'persons' => Person::whereIn('status', ['aktif', 'perlu_verifikasi'])->orderBy('legal_name')->get(['id', 'legal_name'])]);
    }

    public function storeChecklist(Request $r)
    {
        $d = $r->validate(['person_id' => 'required|exists:persons,id', 'kind' => 'required|in:onboarding,offboarding', 'target_date' => 'required|date']);
        $c = Checklist::create($d);
        foreach (ChecklistTemplate::where('kind', $d['kind'])->orderBy('sort')->get() as $t) {
            $c->items()->create(['task' => $t->task, 'owner_role' => $t->owner_role]);
        }
        Audit::log('buat', $c, 'Checklist '.$d['kind']);

        return back()->with('ok', 'Checklist dibuat dari template.');
    }

    public function toggleItem(ChecklistItem $item)
    {
        $item->update(['done' => ! $item->done, 'done_at' => $item->done ? null : now(), 'done_by' => $item->done ? null : auth()->id()]);
        $cl = $item->checklist;
        $cl->update(['status' => $cl->items()->where('done', false)->exists() ? 'berjalan' : 'selesai']);

        return back();
    }

    public function reimbursements()
    {
        return view('hr.reimbursements', ['items' => Reimbursement::with('person', 'reviewer')->latest('expense_date')->get()]);
    }
}
