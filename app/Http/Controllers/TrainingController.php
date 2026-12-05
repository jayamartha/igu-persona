<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Person;
use App\Models\Training;
use App\Models\TrainingMaterial;
use App\Models\TrainingParticipant;
use App\Services\Audit;
use App\Support\Persona;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Kegiatan pelatihan: jadwal, peserta beserta hasilnya, dan berkas materi. */
class TrainingController extends Controller
{
    public const MIMES = ['pdf', 'ppt', 'pptx', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'mp4', 'zip'];

    public function index(Request $r)
    {
        $q = Training::withCount(['participants', 'materials'])->with('department');
        if ($s = $r->query('q')) {
            $q->where(fn ($w) => $w->where('title', 'like', "%$s%")->orWhere('provider', 'like', "%$s%")->orWhere('trainer', 'like', "%$s%"));
        }
        if ($st = $r->query('status')) $q->where('status', $st);
        if ($c = $r->query('kategori')) $q->where('category', $c);
        $year = (int) ($r->query('tahun') ?: Persona::today()->year);
        $q->whereYear('start_date', $year);

        $all = Training::whereYear('start_date', $year);
        $stats = [
            'kegiatan' => (clone $all)->where('status', '!=', 'batal')->count(),
            'selesai' => (clone $all)->where('status', 'selesai')->count(),
            'peserta' => TrainingParticipant::whereHas('training', fn ($t) => $t->whereYear('start_date', $year)->where('status', '!=', 'batal'))->count(),
            'jam' => (float) TrainingParticipant::join('trainings', 'trainings.id', '=', 'training_participants.training_id')
                ->whereYear('trainings.start_date', $year)->whereIn('training_participants.status', ['hadir', 'lulus'])->sum('trainings.hours'),
        ];

        return view('training.index', [
            'items' => $q->orderByDesc('start_date')->get(), 'stats' => $stats, 'year' => $year,
            'departments' => Department::orderBy('name')->get(),
        ]);
    }

    public function store(Request $r)
    {
        $d = $this->validated($r);
        $d['created_by'] = $r->user()->id;
        $d['code'] = 'PLT-'.Persona::today()->format('Y').'-'.str_pad(Training::withoutGlobalScopes()->count() + 1, 3, '0', STR_PAD_LEFT);
        $t = Training::create($d);
        Audit::log('buat', $t, 'Membuat kegiatan pelatihan '.$t->title);

        return redirect()->route('pelatihan.show', $t)->with('ok', 'Kegiatan pelatihan dibuat. Tambahkan peserta dan materinya.');
    }

    public function update(Request $r, Training $training)
    {
        $training->update($this->validated($r));
        Audit::log('ubah', $training, 'Mengubah kegiatan pelatihan');

        return back()->with('ok', 'Kegiatan pelatihan diperbarui.');
    }

    protected function validated(Request $r): array
    {
        return $r->validate([
            'title' => 'required|string|max:200', 'category' => 'required|in:'.implode(',', array_keys(Training::CATEGORIES)),
            'provider' => 'nullable|string|max:150', 'trainer' => 'nullable|string|max:150', 'location' => 'nullable|string|max:150',
            'start_date' => 'required|date', 'end_date' => 'nullable|date|after_or_equal:start_date', 'hours' => 'nullable|numeric|min:0|max:999',
            'cost' => 'nullable|integer|min:0', 'department_id' => 'nullable|exists:departments,id',
            'status' => 'required|in:'.implode(',', array_keys(Training::STATUSES)), 'description' => 'nullable|string|max:3000',
        ], [], ['title' => 'judul', 'start_date' => 'tanggal mulai', 'end_date' => 'tanggal selesai', 'hours' => 'jumlah jam']);
    }

    public function show(Training $training)
    {
        $training->load(['participants.person.department', 'participants.person.position', 'materials.uploader', 'department', 'creator']);
        $taken = $training->participants->pluck('person_id');

        return view('training.show', [
            't' => $training,
            'candidates' => Person::with('department')->whereIn('status', ['aktif', 'perlu_verifikasi'])->whereNotIn('id', $taken)->orderBy('legal_name')->get(['id', 'legal_name', 'department_id', 'employee_no']),
            'departments' => Department::orderBy('name')->get(),
        ]);
    }

    public function addParticipants(Request $r, Training $training)
    {
        $d = $r->validate(['person_ids' => 'nullable|array', 'person_ids.*' => 'exists:persons,id', 'department_id' => 'nullable|exists:departments,id']);
        $ids = collect($d['person_ids'] ?? []);
        if (! empty($d['department_id'])) {
            $ids = $ids->merge(Person::where('department_id', $d['department_id'])->where('status', 'aktif')->where('category', '!=', 'VENDOR')->pluck('id'));
        }
        $n = 0;
        foreach ($ids->unique() as $id) {
            $p = TrainingParticipant::firstOrCreate(['training_id' => $training->id, 'person_id' => $id]);
            $n += $p->wasRecentlyCreated ? 1 : 0;
        }
        Audit::log('ubah', $training, "Menambah $n peserta pelatihan");

        return back()->with($n ? 'ok' : 'err', $n ? "$n peserta ditambahkan." : 'Tidak ada peserta baru yang dipilih.');
    }

    public function updateParticipants(Request $r, Training $training)
    {
        $d = $r->validate([
            'p' => 'required|array', 'p.*.status' => 'required|in:'.implode(',', array_keys(Training::PARTICIPANT_STATUSES)),
            'p.*.score' => 'nullable|numeric|min:0|max:100', 'p.*.certificate_no' => 'nullable|string|max:100',
            'p.*.certificate_expires_on' => 'nullable|date', 'p.*.notes' => 'nullable|string|max:255',
        ]);
        foreach ($d['p'] as $id => $row) {
            $training->participants()->whereKey($id)->update($row);
        }
        Audit::log('ubah', $training, 'Memperbarui kehadiran dan hasil peserta');

        return back()->with('ok', 'Kehadiran dan hasil peserta disimpan.');
    }

    public function removeParticipant(Training $training, TrainingParticipant $participant)
    {
        abort_unless($participant->training_id === $training->id, 404);
        $name = $participant->person?->legal_name;
        $participant->delete();
        Audit::log('ubah', $training, 'Menghapus peserta '.$name);

        return back()->with('ok', 'Peserta dihapus dari kegiatan.');
    }

    public function uploadMaterial(Request $r, Training $training)
    {
        $max = max(20480, (int) config('persona.max_upload_kb'));
        $d = $r->validate([
            'title' => 'nullable|string|max:200', 'files' => 'required|array|max:10',
            'files.*' => "file|max:$max|mimes:".implode(',', self::MIMES), 'shared' => 'nullable|boolean',
        ], [], ['files' => 'berkas materi', 'files.*' => 'berkas materi']);
        foreach ($r->file('files') as $f) {
            $ext = strtolower($f->getClientOriginalExtension());
            $path = 'training/'.$training->id.'/'.Str::uuid().'.'.$ext;
            Storage::disk('local')->put($path, file_get_contents($f->getRealPath()));
            $name = preg_replace('/[^A-Za-z0-9 ._()-]/', '', $f->getClientOriginalName()) ?: 'materi.'.$ext;
            $training->materials()->create([
                'title' => count($r->file('files')) === 1 && ! empty($d['title']) ? $d['title'] : pathinfo($name, PATHINFO_FILENAME),
                'disk' => 'local', 'path' => $path, 'original_name' => $name, 'mime' => $f->getMimeType() ?: 'application/octet-stream',
                'size' => $f->getSize(), 'sha256' => hash_file('sha256', $f->getRealPath()),
                'shared_with_participants' => $r->boolean('shared', true), 'uploaded_by' => $r->user()->id,
            ]);
        }
        Audit::log('unggah', $training, 'Mengunggah '.count($r->file('files')).' berkas materi');

        return back()->with('ok', count($r->file('files')).' berkas materi diunggah.');
    }

    public function downloadMaterial(Request $r, TrainingMaterial $material)
    {
        $u = $r->user();
        $isParticipant = $u->person_id && $material->shared_with_participants
            && TrainingParticipant::where('training_id', $material->training_id)->where('person_id', $u->person_id)->exists();
        abort_unless($u->canDo('pelatihan.lihat') || $isParticipant, 403);
        abort_unless(Storage::disk($material->disk)->exists($material->path), 404);
        Audit::log('unduh', $material->training, 'Mengunduh materi '.$material->original_name);

        $inline = str_starts_with($material->mime, 'image/') || $material->mime === 'application/pdf' || str_starts_with($material->mime, 'video/');

        return response(Storage::disk($material->disk)->get($material->path), 200, [
            'Content-Type' => $material->mime,
            'Content-Disposition' => ($inline && ! $r->boolean('unduh') ? 'inline' : 'attachment').'; filename="'.$material->original_name.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function deleteMaterial(TrainingMaterial $material)
    {
        $t = $material->training;
        Storage::disk($material->disk)->delete($material->path);
        $material->delete();
        Audit::log('hapus', $t, 'Menghapus materi '.$material->original_name);

        return back()->with('ok', 'Berkas materi dihapus.');
    }
}
