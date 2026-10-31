<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Controller;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\Kelas;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;

class PklController extends Controller
{
    public function index(Request $request)
    {
        $tahunAktif = TahunAjaran::where('is_active', true)->first();

        // Ambil daftar siswa yang sedang berstatus PKL
        $query = Siswa::with(['kelas.konsentrasiKeahlian'])
            ->where('status', 'pkl')
            ->when($request->search, function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nama', 'like', "%{$search}%")
                        ->orWhere('nisn', 'like', "%{$search}%")
                        ->orWhere('nis', 'like', "%{$search}%")
                        ->orWhere('tempat_pkl', 'like', "%{$search}%");
                });
            });

        return Inertia::render('Akademik/Pkl/Index', [
            'tahunAjaranList' => TahunAjaran::all(),
            'tahunAktif' => $tahunAktif,
            'kelasList' => Kelas::with('konsentrasiKeahlian')->get(),
            'pklList' => $query->latest()->paginate(10)->withQueryString(),
            'filters' => $request->only(['search']),
        ]);
    }

    /**
     * API untuk mencari siswa AKTIF saja (Siswa Lulus/Alumni otomatis disaring)
     */
    public function searchSiswaAktif(Request $request)
    {
        $search = $request->input('search');
        $kelasId = $request->input('kelas_id');

        $query = Siswa::query()
            ->where('status', 'aktif'); // Hanya siswa aktif sekolah

        if (!empty($kelasId) && $kelasId !== 'semua') {
            $query->where('kelas_id', $kelasId);
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('nisn', 'like', "%{$search}%")
                  ->orWhere('nis', 'like', "%{$search}%");
            });
        }

        $siswa = $query->take(20)->get(['id', 'nisn', 'nis', 'nama', 'jenis_kelamin', 'kelas_id', 'status']);

        return response()->json($siswa);
    }

    public function store(Request $request)
    {
        $request->validate([
            'siswa_ids' => 'required|array|min:1',
            'siswa_ids.*' => 'exists:siswas,id',
            'tempat_pkl' => 'required|string|max:255',
            'tanggal_mulai' => 'nullable|date',
            'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal_mulai',
        ]);

        DB::transaction(function () use ($request) {
            foreach ($request->siswa_ids as $siswaId) {
                // Hanya update siswa berstatus aktif (mencegah alumni ikut ter-update)
                $siswa = Siswa::where('status', 'aktif')->findOrFail($siswaId);

                $siswa->update([
                    'status' => 'pkl',
                    'tempat_pkl' => $request->tempat_pkl,
                    'tanggal_mulai_pkl' => $request->tanggal_mulai,
                    'tanggal_selesai_pkl' => $request->tanggal_selesai,
                ]);
            }
        });

        return back()->with('success', 'Siswa berhasil didaftarkan ke tempat PKL.');
    }

    public function destroy($id)
    {
        $siswa = Siswa::where('status', 'pkl')->findOrFail($id);

        // Kembalikan status ke 'aktif' dan hapus penempatan PKL
        $siswa->update([
            'status' => 'aktif',
            'tempat_pkl' => null,
            'tanggal_mulai_pkl' => null,
            'tanggal_selesai_pkl' => null,
        ]);

        return back()->with('success', 'Siswa berhasil ditarik dari PKL dan kembali aktif di kelas.');
    }
}