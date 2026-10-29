<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Controller;
use App\Models\KonsentrasiKeahlian;
use App\Models\ProgramKeahlian;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Validation\Rule;

class KonsentrasiKeahlianController extends Controller
{
    public function index()
    {
        return Inertia::render('Akademik/Konsentrasi/Index', [
            'konsentrasiList' => KonsentrasiKeahlian::with('programKeahlian.bidangKeahlian')->latest()->paginate(10),
            'programList' => ProgramKeahlian::with('bidangKeahlian')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'program_keahlian_id' => ['required', 'exists:program_keahlians,id'],
            'kode' => ['required', 'string', 'max:15', Rule::unique(KonsentrasiKeahlian::class, 'kode')],
            'nama' => ['required', 'string', 'max:255'],
        ]);

        KonsentrasiKeahlian::create($validated);

        return back()->with('success', 'Konsentrasi Keahlian berhasil ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $konsentrasi = KonsentrasiKeahlian::findOrFail($id);

        $validated = $request->validate([
            'program_keahlian_id' => ['required', 'exists:program_keahlians,id'],
            'kode' => ['required', 'string', 'max:15', Rule::unique(KonsentrasiKeahlian::class, 'kode')->ignore($id)],
            'nama' => ['required', 'string', 'max:255'],
        ]);

        $konsentrasi->update($validated);

        return back()->with('success', 'Konsentrasi Keahlian berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        KonsentrasiKeahlian::findOrFail($id)->delete();

        return back()->with('success', 'Konsentrasi Keahlian berhasil dihapus.');
    }
}