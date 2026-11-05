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
            'tahunAjaranList' => TahunAjaran::orderBy('nama', 'desc')->paginate(10),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => [
                'required',
                'string',
                'max:20',
                'regex:/^\d{4}\/\d{4}$/',
                Rule::unique('tahun_ajarans', 'nama'),
            ],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'nama.required' => 'Tahun Ajaran wajib diisi (contoh: 2026/2027).',
            'nama.regex'    => 'Format Tahun Ajaran harus YYYY/YYYY (contoh: 2026/2027).',
            'nama.unique'   => 'Tahun Ajaran tersebut sudah terdaftar di dalam sistem.',
        ]);

        $validated['semester'] = null;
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
            'nama' => [
                'required',
                'string',
                'max:20',
                'regex:/^\d{4}\/\d{4}$/',
                Rule::unique('tahun_ajarans', 'nama')->ignore($tahunAjaran->id),
            ],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'nama.required' => 'Tahun Ajaran wajib diisi (contoh: 2026/2027).',
            'nama.regex'    => 'Format Tahun Ajaran harus YYYY/YYYY (contoh: 2026/2027).',
            'nama.unique'   => 'Tahun Ajaran tersebut sudah terdaftar di dalam sistem.',
        ]);

        $validated['semester'] = null;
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
            return back()->with('error', "Tahun Ajaran {$tahunAjaran->nama} sedang berstatus Aktif Berjalan dan tidak boleh dihapus.");
        }

        $usedInRiwayat = \App\Models\RiwayatKelasSiswa::where('tahun_ajaran_id', $tahunAjaran->id)->exists();
        $usedInSiswa = \App\Models\Siswa::where('tahun_ajaran_id', $tahunAjaran->id)->exists();

        if ($usedInRiwayat || $usedInSiswa) {
            return back()->with(
                'error',
                "Tahun Ajaran {$tahunAjaran->nama} tidak dapat dihapus karena sudah memiliki data riwayat kelas siswa yang terikat di dalamnya."
            );
        }

        $tahunAjaran->delete();

        return back()->with('success', 'Tahun Ajaran berhasil dihapus.');
    }
}