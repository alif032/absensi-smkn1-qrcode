<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class TahunAjaranController extends Controller
{
    public function index()
    {
        return Inertia::render('TahunAjaran/Index', [
            'tahunAjaranList' => TahunAjaran::orderBy('id', 'desc')->paginate(10),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:20'],
            'semester' => [
                'required', 
                'in:Ganjil,Genap',
                // Mencegah duplikasi kombinasi nama tahun ajaran dan semester yang sama
                Rule::unique('tahun_ajarans')->where(function ($query) use ($request) {
                    return $query->where('nama', $request->nama)
                                 ->where('semester', $request->semester);
                }),
            ],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        DB::transaction(function () use ($validated) {
            if ($validated['is_active']) {
                TahunAjaran::query()->update(['is_active' => false]);
            }

            TahunAjaran::create($validated);
        });

        return back()->with('success', 'Tahun Ajaran berhasil ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $tahunAjaran = TahunAjaran::findOrFail($id);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:20'],
            'semester' => [
                'required', 
                'in:Ganjil,Genap',
                Rule::unique('tahun_ajarans')->where(function ($query) use ($request) {
                    return $query->where('nama', $request->nama)
                                 ->where('semester', $request->semester);
                })->ignore($tahunAjaran->id),
            ],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        DB::transaction(function () use ($tahunAjaran, $validated) {
            if ($validated['is_active']) {
                TahunAjaran::where('id', '!=', $tahunAjaran->id)->update(['is_active' => false]);
            }

            $tahunAjaran->update($validated);
        });

        return back()->with('success', 'Tahun Ajaran berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $tahunAjaran = TahunAjaran::findOrFail($id);
        
        if ($tahunAjaran->is_active) {
            return back()->with('error', 'Tahun ajaran yang sedang aktif tidak dapat dihapus.');
        }

        $tahunAjaran->delete();
        return back()->with('success', 'Tahun Ajaran berhasil dihapus.');
    }
}