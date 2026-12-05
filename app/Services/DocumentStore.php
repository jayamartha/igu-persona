<?php

namespace App\Services;

use App\Models\Document;
use App\Models\DocumentVersion;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Penyimpanan berkas privat (di luar public web root). Versi tidak pernah ditimpa (KON 05),
 * hash SHA-256 dicatat untuk pemeriksaan integritas (KON 11).
 */
class DocumentStore
{
    const MIMES = [
        'pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ];

    public static function sanitizeName(string $name): string
    {
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $base = Str::limit(preg_replace('/[^A-Za-z0-9 ._()-]/', '', pathinfo($name, PATHINFO_FILENAME)), 120, '');

        return trim($base).'.'.$ext;
    }

    /** @param UploadedFile|string $file  UploadedFile atau path lokal (impor) */
    public static function addVersion(Document $doc, $file, array $attrs = []): DocumentVersion
    {
        if ($file instanceof UploadedFile) {
            $original = $file->getClientOriginalName();
            $contents = file_get_contents($file->getRealPath());
        } else {
            $original = $attrs['original_name'] ?? basename($file);
            $contents = file_get_contents($file);
        }
        unset($attrs['original_name']);
        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        if (! isset(self::MIMES[$ext])) {
            throw new \InvalidArgumentException('Jenis berkas tidak diizinkan: '.$ext);
        }
        // validasi struktur sederhana (magic bytes)
        $magic = substr($contents, 0, 4);
        $ok = match ($ext) {
            'pdf' => str_starts_with($contents, '%PDF'),
            'png' => $magic === "\x89PNG",
            'jpg', 'jpeg' => str_starts_with($contents, "\xFF\xD8"),
            'docx' => str_starts_with($contents, "PK"),
        };
        if (! $ok) {
            throw new \InvalidArgumentException('Isi berkas tidak sesuai dengan ekstensinya.');
        }

        $prev = $doc->versions()->first();
        $path = 'documents/'.now()->format('Y/m').'/'.Str::uuid().'.'.$ext;
        Storage::disk('local')->put($path, $contents);

        return $doc->versions()->create(array_merge([
            'version_no' => ($prev?->version_no ?? 0) + 1,
            'disk' => 'local',
            'path' => $path,
            'original_name' => self::sanitizeName($original),
            'mime' => self::MIMES[$ext],
            'size' => strlen($contents),
            'sha256' => hash('sha256', $contents),
            'previous_version_id' => $prev?->id,
            'uploaded_by' => auth()->id(),
        ], $attrs));
    }

    public static function verify(DocumentVersion $v): bool
    {
        return Storage::disk($v->disk)->exists($v->path)
            && hash('sha256', Storage::disk($v->disk)->get($v->path)) === $v->sha256;
    }
}
