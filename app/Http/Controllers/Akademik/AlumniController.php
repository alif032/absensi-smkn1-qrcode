<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Controller;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Support\AcademicScope;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;

class AlumniController extends Controller
{
    public function index(Request $request)
    {
        $query = Siswa::with([
            'kelas.konsentrasiKeahlian.programKeahlian', 
            'riwayatKelas.tahunAjaran'
        ])->where('status', 'lulus');

        AcademicScope::applyToSiswa($query);

        // Filter berdasarkan ID Tahun Ajaran Kelulusan secara langsung
        if ($request->filled('tahun_ajaran_id') && $request->tahun_ajaran_id !== '') {
            $tahunId = (int) $request->tahun_ajaran_id;

            $query->whereHas('riwayatKelas', function ($sub) use ($tahunId) {
                $sub->where('tahun_ajaran_id', $tahunId);
            });
        }

        // Filter Pencarian Nama / NISN / NIS
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('nisn', 'like', "%{$search}%")
                  ->orWhere('nis', 'like', "%{$search}%");
            });
        }

        return Inertia::render('Akademik/Alumni/Index', [
            'alumniList' => $query->latest()->paginate(10)->withQueryString(),
            'tahunAjaranList' => TahunAjaran::orderBy('id', 'desc')->get(),
            'filters' => $request->only(['tahun_ajaran_id', 'search']),
        ]);
    }

    public function show($id)
    {
        $alumni = Siswa::with([
            'kelas.konsentrasiKeahlian.programKeahlian.bidangKeahlian',
            'riwayatKelas.tahunAjaran',
            'riwayatKelas.kelas'
        ])->where('status', 'lulus')->findOrFail($id);

        return Inertia::render('Akademik/Alumni/Show', [
            'alumni' => $alumni,
        ]);
    }

    public function update(Request $request, $id)
    {
        $alumni = Siswa::where('status', 'lulus')->findOrFail($id);

        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'nisn' => 'required|string|max:10|unique:siswas,nisn,' . $alumni->id,
            'nis' => 'nullable|string|max:10|unique:siswas,nis,' . $alumni->id,
            'jenis_kelamin' => 'required|in:L,P',
            'tempat_lahir' => 'required|string|max:100',
            'tanggal_lahir' => 'required|date',
            'agama' => 'required|string|max:20',
            'no_hp_ortu' => 'nullable|string|max:20',
        ]);

        $alumni->update($validated);

        return back()->with('success', 'Data alumni berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $alumni = Siswa::where('status', 'lulus')->findOrFail($id);
        
        DB::transaction(function () use ($alumni) {
            $alumni->riwayatKelas()->delete();
            $alumni->delete();
        });

        return back()->with('success', 'Data alumni berhasil dihapus dari sistem.');
    }
}