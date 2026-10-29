<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Controller;
use App\Models\ProgramKeahlian;
use App\Models\BidangKeahlian;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Validation\Rule;

class ProgramKeahlianController extends Controller
{
    public function index()
    {
        return Inertia::render('Akademik/Program/Index', [
            'programList' => ProgramKeahlian::with('bidangKeahlian')->latest()->paginate(10),
            'bidangList' => BidangKeahlian::all(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'bidang_keahlian_id' => ['required', 'exists:bidang_keahlians,id'],
            'kode' => ['required', 'string', 'max:10', Rule::unique(ProgramKeahlian::class, 'kode')],
            'nama' => ['required', 'string', 'max:255'],
        ]);

        ProgramKeahlian::create($validated);

        return back()->with('success', 'Program Keahlian berhasil ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $program = ProgramKeahlian::findOrFail($id);

        $validated = $request->validate([
            'bidang_keahlian_id' => ['required', 'exists:bidang_keahlians,id'],
            'kode' => ['required', 'string', 'max:10', Rule::unique(ProgramKeahlian::class, 'kode')->ignore($id)],
            'nama' => ['required', 'string', 'max:255'],
        ]);

        $program->update($validated);

        return back()->with('success', 'Program Keahlian berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        ProgramKeahlian::findOrFail($id)->delete();

        return back()->with('success', 'Program Keahlian berhasil dihapus.');
    }
}