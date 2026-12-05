<?php

namespace App\Http\Controllers;

use App\Models\AppRule;
use App\Models\ImpactReview;
use App\Models\Regulation;
use Illuminate\Http\Request;

class RegulationController extends Controller
{
    public function index(Request $r)
    {
        $q = Regulation::withCount('rules');
        if ($r->kategori) { $q->where('category', $r->kategori); }

        return view('regulations.index', ['regs' => $q->orderByDesc('year')->get(), 'reviews' => ImpactReview::with('regulation')->latest()->get(),
            'categories' => Regulation::distinct()->pluck('category')]);
    }

    public function show(Regulation $regulation)
    {
        return view('regulations.show', ['r' => $regulation->load('outgoing.to', 'incoming.from', 'versions', 'impactReviews', 'rules')]);
    }

    public function rules()
    {
        return view('regulations.rules', ['rules' => AppRule::with('regulation')->orderBy('code')->orderByDesc('effective_from')->get()]);
    }
}
