<?php

namespace App\Http\Controllers;

use App\Models\Amendment;
use App\Models\Contract;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Person;
use App\Services\Audit;
use App\Services\DocumentStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    public function index(Request $r)
    {
        $q = Document::with('person.department', 'latestVersion', 'documentable')->whereNotNull('person_id');
        if ($r->kategori) { $q->where('category', $r->kategori); }
        if ($r->q) { $q->where(fn ($w) => $w->where('title', 'like', "%{$r->q}%")->orWhereHas('person', fn ($p) => $p->where('legal_name', 'like', "%{$r->q}%"))); }
        $docs = $q->latest()->paginate(30)->withQueryString();
        // personel aktif tanpa dokumen wajib
        $required = config('persona.required_docs');
        $missing = Person::whereIn('status', ['aktif', 'perlu_verifikasi'])->with('documents:id,person_id,category')->get()
            ->map(fn ($p) => ['p' => $p, 'missing' => array_values(array_diff($required, $p->documents->pluck('category')->all()))])
            ->filter(fn ($x) => $x['missing'])->sortByDesc(fn ($x) => count($x['missing']));
        $byCat = Document::whereNotNull('person_id')->selectRaw('category, count(*) n')->groupBy('category')->pluck('n', 'category');

        return view('documents.index', compact('docs', 'missing', 'byCat'));
    }

    protected function resolveOwner(string $type, int $id)
    {
        return match ($type) {
            'person' => Person::findOrFail($id),
            'contract' => Contract::findOrFail($id),
            'amendment' => Amendment::findOrFail($id),
            default => abort(422),
        };
    }

    public function store(Request $r)
    {
        $max = config('persona.max_upload_kb');
        $d = $r->validate([
            'documentable_type' => 'required|in:person,contract,amendment', 'documentable_id' => 'required|integer',
            'category' => 'required|in:'.implode(',', array_keys(config('persona.doc_categories'))), 'title' => 'required|string|max:200',
            'classification' => 'required|in:umum,internal,terbatas,rahasia', 'file' => "required|file|max:$max|mimes:pdf,jpg,jpeg,png,docx",
            'expires_on' => 'nullable|date',
        ]);
        $owner = $this->resolveOwner($d['documentable_type'], $d['documentable_id']);
        $personId = $owner instanceof Person ? $owner->id : ($owner instanceof Contract ? $owner->person_id : $owner->contract->person_id);
        $doc = Document::create([
            'documentable_type' => $owner::class, 'documentable_id' => $owner->id, 'person_id' => $personId, 'category' => $d['category'],
            'title' => $d['title'], 'classification' => $d['classification'], 'expires_on' => $d['expires_on'] ?? null,
            'retention_rule' => in_array($d['category'], ['naskah_ttd', 'lampiran', 'bukti_pencatatan', 'bukti_serah_terima']) ? 'Masa hubungan kerja + 10 tahun' : 'Masa hubungan kerja + 2 tahun',
            'created_by' => auth()->id(),
        ]);
        try {
            DocumentStore::addVersion($doc, $r->file('file'), ['is_signed_copy' => $d['category'] === 'naskah_ttd', 'signature_kind' => $d['category'] === 'naskah_ttd' ? 'scan' : null, 'reason' => 'Unggahan awal']);
        } catch (\InvalidArgumentException $e) {
            $doc->forceDelete();

            return back()->with('err', $e->getMessage());
        }
        if ($owner instanceof Contract && $d['category'] === 'naskah_ttd') {
            $owner->update(['evidence_status' => $owner->documents()->where('category', 'bukti_serah_terima')->exists() ? 'lengkap' : 'belum_lengkap', 'document_status' => 'bertanda_tangan']);
        }
        if ($owner instanceof Contract && $d['category'] === 'bukti_serah_terima' && $owner->documents()->where('category', 'naskah_ttd')->exists()) {
            $owner->update(['evidence_status' => 'lengkap', 'next_action' => null]);
        }
        Audit::log('unggah', $doc, 'Mengunggah '.$doc->title);

        return back()->with('ok', 'Dokumen diunggah dan hash SHA-256 dicatat.');
    }

    /** KON 05: berkas tidak ditimpa; koreksi menjadi versi baru dengan alasan. */
    public function addVersion(Request $r, Document $document)
    {
        $max = config('persona.max_upload_kb');
        $d = $r->validate(['file' => "required|file|max:$max|mimes:pdf,jpg,jpeg,png,docx", 'reason' => 'required|string|max:255']);
        try {
            $v = DocumentStore::addVersion($document, $r->file('file'), ['reason' => $d['reason'], 'is_signed_copy' => $document->category === 'naskah_ttd', 'signature_kind' => $document->category === 'naskah_ttd' ? 'scan' : null]);
        } catch (\InvalidArgumentException $e) {
            return back()->with('err', $e->getMessage());
        }
        Audit::log('revisi', $document, "Versi baru v{$v->version_no}: {$d['reason']}");

        return back()->with('ok', "Versi v{$v->version_no} ditambahkan. Versi sebelumnya tetap tersimpan.");
    }

    public function legalHold(Request $r, Document $document)
    {
        $d = $r->validate(['reason' => 'nullable|string|max:255']);
        $document->update(['legal_hold' => ! $document->legal_hold, 'legal_hold_reason' => $document->legal_hold ? null : ($d['reason'] ?? 'Sengketa')]);
        Audit::log('ubah', $document, $document->legal_hold ? 'Legal hold diaktifkan' : 'Legal hold dicabut');

        return back()->with('ok', 'Status legal hold diperbarui.');
    }

    public function release(Document $document)
    {
        $document->update(['released_to_owner' => ! $document->released_to_owner]);
        Audit::log('ubah', $document, $document->released_to_owner ? 'Dirilis ke layanan mandiri pemilik' : 'Rilis dicabut');

        return back()->with('ok', 'Status rilis dokumen diperbarui.');
    }

    protected function authorizeVersion(DocumentVersion $version)
    {
        $doc = $version->document()->withTrashed()->firstOrFail();
        abort_unless($doc->canBeReadBy(auth()->user()), 403, 'Anda tidak berwenang membaca berkas ini.');

        return $doc;
    }

    public function preview(DocumentVersion $version)
    {
        $doc = $this->authorizeVersion($version);
        abort_unless($version->isPreviewable(), 415, 'Draf DOCX tidak dipratinjau; unduh sesuai izin.');
        Audit::log('pratinjau', $doc, 'Pratinjau '.$doc->title." v{$version->version_no}");

        return response(Storage::disk($version->disk)->get($version->path), 200, [
            'Content-Type' => $version->mime, 'Content-Disposition' => 'inline; filename="'.$version->original_name.'"',
            'Cache-Control' => 'private, no-store, max-age=0', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function download(DocumentVersion $version)
    {
        $doc = $this->authorizeVersion($version);
        abort_unless(auth()->user()->canDo('berkas.unduh') || auth()->user()->role === 'personel' || auth()->user()->role === 'finance', 403);
        Audit::log('unduh', $doc, 'Mengunduh '.$doc->title." v{$version->version_no}");

        return Storage::disk($version->disk)->download($version->path, $version->original_name, ['Cache-Control' => 'private, no-store']);
    }

    public function verify(DocumentVersion $version)
    {
        $doc = $this->authorizeVersion($version);
        $ok = DocumentStore::verify($version);
        Audit::log('verifikasi', $doc, 'Pemeriksaan integritas hash: '.($ok ? 'cocok' : 'TIDAK cocok'));

        return back()->with($ok ? 'ok' : 'err', $ok ? "Integritas v{$version->version_no} terverifikasi: SHA-256 cocok." : 'Hash tidak cocok! Berkas mungkin berubah.');
    }
}
