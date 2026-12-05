<?php

namespace App\Http\Controllers;

use App\Models\ImportBatch;
use App\Services\Audit;
use App\Services\ContractImporter;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Impor data kontrak dari Excel (+ ZIP PDF) melalui layar, ke area staging yang dapat ditelusuri per baris. */
class ImportController extends Controller
{
    public function index()
    {
        return view('import.index', ['batches' => ImportBatch::with('creator')->latest()->get(), 'employers' => \App\Support\Tenant::employerOptions()]);
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'kind' => 'required|in:pkwt,dw',
            'excel' => 'required|file|mimes:xlsx,xls|max:20480',
            'pdf_zip' => 'nullable|file|mimes:zip|max:204800',
            'employer_id' => 'nullable|exists:employers,id',
        ]);
        abort_unless(empty($d['employer_id']) || \App\Support\Tenant::allows((int) $d['employer_id']), 403, 'PT tidak dapat dipilih.');
        $dir = storage_path('app/import/unggahan/'.now()->format('Ymd-His'));
        @mkdir($dir, 0775, true);
        $safe = fn ($f) => Str::of(pathinfo($f->getClientOriginalName(), PATHINFO_FILENAME))->replaceMatches('/[^A-Za-z0-9 _().-]/', '')->limit(80, '')->trim().'.'.strtolower($f->getClientOriginalExtension());
        $excel = $r->file('excel')->move($dir, $safe($r->file('excel')))->getPathname();
        $zip = $r->hasFile('pdf_zip') ? $r->file('pdf_zip')->move($dir, $safe($r->file('pdf_zip')))->getPathname() : null;

        $imp = new ContractImporter;
        try {
            $batch = $d['kind'] === 'pkwt' ? $imp->importPkwt($excel, $zip, $d['employer_id'] ?? null) : $imp->importDw($excel, $zip, $d['employer_id'] ?? null);
        } catch (\Throwable $e) {
            report($e);

            return back()->with('err', 'Berkas tidak dapat dibaca sebagai format '.strtoupper($d['kind']).' standar: '.Str::limit($e->getMessage(), 160));
        }
        if ($batch && ! $batch->created_by) {
            $batch->update(['created_by' => auth()->id()]);
        }
        Audit::log('impor', $batch, 'Impor '.strtoupper($d['kind']).' dari layar: '.basename($excel));

        return redirect()->route('impor.show', $batch)->with('ok', implode(' ', $imp->log));
    }

    public function show(ImportBatch $batch)
    {
        return view('settings.batch', ['b' => $batch->load('rows.person')]);
    }
}
