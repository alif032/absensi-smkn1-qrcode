<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\KonsentrasiKeahlian;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Validation\Rule;

class KelasController extends Controller
{
    public function index()
    {
        return Inertia::render('Akademik/Kelas/Index', [
            'kelasList' => Kelas::with('konsentrasiKeahlian.programKeahlian')->latest()->paginate(10),
            'konsentrasiList' => KonsentrasiKeahlian::all(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'konsentrasi_keahlian_id' => ['required', 'exists:konsentrasi_keahlians,id'],
            'tingkat' => ['required', Rule::in(['X', 'XI', 'XII', '10', '11', '12'])],
            'nama' => ['required', 'string', 'max:255'],
        ]);

        Kelas::create($validated);

        return back()->with('success', 'Kelas / Rombel berhasil ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $kelas = Kelas::findOrFail($id);

        $validated = $request->validate([
            'konsentrasi_keahlian_id' => ['required', 'exists:konsentrasi_keahlians,id'],
            'tingkat' => ['required', Rule::in(['X', 'XI', 'XII', '10', '11', '12'])],
            'nama' => ['required', 'string', 'max:255'],
        ]);

        $kelas->update($validated);

        return back()->with('success', 'Kelas / Rombel berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        Kelas::findOrFail($id)->delete();

        return back()->with('success', 'Kelas berhasil dihapus.');
    }
}