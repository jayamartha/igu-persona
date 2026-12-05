<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Person;
use App\Services\Audit;
use App\Services\DocumentStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Pas foto personel. Foto dikompres di browser menjadi JPG < 200 KB sebelum diunggah;
 * server memeriksa ulang dan mengompres lagi bila perlu, lalu menyimpannya sebagai dokumen
 * kategori "Pas foto" (berversi, hash SHA-256) sehingga ikut dihitung dalam kelengkapan data.
 */
class PhotoController extends Controller
{
    public const MAX_BYTES = 200 * 1024;

    protected function canView(Person $p): bool
    {
        $u = auth()->user();

        return $u->person_id === $p->id || $u->canDo('personel.lihat') || $u->canDo('dw.lihat');
    }

    protected function canEdit(Person $p): bool
    {
        $u = auth()->user();

        return $u->person_id === $p->id || $u->canDo('personel.kelola');
    }

    public function show(Person $person)
    {
        abort_unless($this->canView($person), 403);
        $v = $person->photoVersion;
        abort_unless($v && Storage::disk($v->disk)->exists($v->path), 404);

        return response(Storage::disk($v->disk)->get($v->path), 200, [
            'Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, max-age=604800',
        ]);
    }

    public function store(Request $r, Person $person)
    {
        abort_unless($this->canEdit($person), 403);
        $r->validate(['foto' => 'required|file|max:8192|mimes:jpg,jpeg,png,webp'], [], ['foto' => 'pas foto']);

        $jpg = self::toJpeg($r->file('foto')->getRealPath());
        if ($jpg === null) {
            return back()->with('err', 'Berkas foto tidak dapat dibaca. Gunakan JPG atau PNG.');
        }
        $tmp = tempnam(sys_get_temp_dir(), 'foto');
        file_put_contents($tmp, $jpg);

        $doc = Document::firstOrCreate(
            ['documentable_type' => Person::class, 'documentable_id' => $person->id, 'category' => 'pas_foto'],
            ['person_id' => $person->id, 'title' => 'Pas foto '.$person->legal_name, 'classification' => 'internal',
                'retention_rule' => 'Masa hubungan kerja + 2 tahun', 'created_by' => auth()->id()]
        );
        $v = DocumentStore::addVersion($doc, $tmp, ['original_name' => 'pas-foto.jpg', 'reason' => 'Unggah pas foto']);
        @unlink($tmp);
        $person->update(['photo_version_id' => $v->id]);
        Audit::log('unggah', $doc, 'Mengunggah pas foto ('.round($v->size / 1024).' KB)');

        return back()->with('ok', 'Pas foto disimpan ('.round($v->size / 1024).' KB).');
    }

    /** Ubah gambar apa pun menjadi JPG maksimal 600×800 px dan < 200 KB. */
    public static function toJpeg(string $path): ?string
    {
        $raw = file_get_contents($path);
        if (strlen($raw) <= self::MAX_BYTES && str_starts_with($raw, "\xFF\xD8") && ($s = @getimagesize($path)) && $s[0] <= 1200) {
            return $raw; // sudah dikompres oleh browser
        }
        $img = @imagecreatefromstring($raw);
        if (! $img) {
            return null;
        }
        if (function_exists('exif_read_data') && str_starts_with($raw, "\xFF\xD8")) {
            $o = @exif_read_data($path)['Orientation'] ?? 1;
            $img = match ($o) { 3 => imagerotate($img, 180, 0), 6 => imagerotate($img, -90, 0), 8 => imagerotate($img, 90, 0), default => $img };
        }
        [$w, $h] = [imagesx($img), imagesy($img)];
        $scale = min(1, 600 / $w, 800 / $h);
        for ($q = 85; ; $q -= 10) {
            $nw = max(1, (int) round($w * $scale));
            $nh = max(1, (int) round($h * $scale));
            $dst = imagecreatetruecolor($nw, $nh);
            imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
            imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
            ob_start();
            imagejpeg($dst, null, max($q, 40));
            $out = ob_get_clean();
            if (strlen($out) < self::MAX_BYTES) {
                return $out;
            }
            if ($q <= 45) {
                $scale *= 0.8;
                $q = 95;
            }
        }
    }
}
