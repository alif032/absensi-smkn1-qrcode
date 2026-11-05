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
            'kelas.waliKelas',
            'riwayatKelas.tahunAjaran',
            'riwayatKelas.waliKelas',
        ])->where('status', 'lulus');

        AcademicScope::applyToSiswa($query);

        // Filter berdasarkan Angkatan (Cohort Masuk)
        if ($request->filled('angkatan') && $request->angkatan !== '') {
            $query->where('angkatan', $request->angkatan);
        }

        // Filter berdasarkan ID Tahun Ajaran Kelulusan (kunci pada status_pembelajaran = 'lulus')
        if ($request->filled('tahun_ajaran_id') && $request->tahun_ajaran_id !== '') {
            $tahunId = (int) $request->tahun_ajaran_id;

            $query->whereHas('riwayatKelas', function ($sub) use ($tahunId) {
                $sub->where('tahun_ajaran_id', $tahunId)
                    ->where('status_pembelajaran', 'lulus');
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

        // Ambil daftar unik angkatan alumni untuk dropdown filter di UI
        $angkatanQuery = Siswa::where('status', 'lulus')
            ->whereNotNull('angkatan')
            ->where('angkatan', '!=', '');
        AcademicScope::applyToSiswa($angkatanQuery);

        return Inertia::render('Akademik/Alumni/Index', [
            'alumniList'      => $query->latest('updated_at')->paginate(10)->withQueryString(),
            'tahunAjaranList' => TahunAjaran::orderBy('nama', 'desc')->get(),
            'angkatanList'    => $angkatanQuery->select('angkatan')->distinct()->orderByDesc('angkatan')->pluck('angkatan'),
            'filters'         => $request->only(['tahun_ajaran_id', 'angkatan', 'search']),
        ]);
    }

    public function show($id)
    {
        $alumniQuery = Siswa::with([
            'kelas.konsentrasiKeahlian.programKeahlian',
            'riwayatKelas.kelas',
            'riwayatKelas.waliKelas',
            'riwayatKelas.tahunAjaran',
        ])->where('status', 'lulus');

        AcademicScope::applyToSiswa($alumniQuery);
        $alumni = $alumniQuery->findOrFail($id);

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
            'angkatan' => 'nullable|string|max:20',
            'jenis_kelamin' => 'required|in:L,P',
            'tempat_lahir' => 'required|string|max:100',
            'tanggal_lahir' => 'required|date',
            'agama' => 'required|string|max:20',
            'no_hp_ortu' => 'nullable|string|max:20',
            'catatan_mutasi' => 'nullable|string|max:500',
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