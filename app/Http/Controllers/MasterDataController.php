<?php

namespace App\Http\Controllers;

use App\Models\ComplaintCategory;
use App\Models\ProblemFactor;
use Illuminate\Http\Request;

class MasterDataController extends Controller
{
    public function storeCategory(Request $request)
    {
        abort_unless($request->user()->hasDepartment(['qc', 'ppic']), 403, 'Hanya QC atau PPIC yang dapat menambah Kategori Keluhan.');

        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:complaint_categories,name',
            'description' => 'nullable|string|max:255',
        ]);

        ComplaintCategory::create($validated);

        return back()->with('success', 'Kategori keluhan baru berhasil ditambahkan.');
    }

    public function storeProblem(Request $request)
    {
        abort_unless($request->user()->hasDepartment(['qc', 'ppic']), 403, 'Hanya QC atau PPIC yang dapat menambah Faktor Problem.');

        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:problem_factors,name',
            'description' => 'nullable|string|max:255',
        ]);

        ProblemFactor::create($validated);

        return back()->with('success', 'Faktor problem baru berhasil ditambahkan.');
    }
}
