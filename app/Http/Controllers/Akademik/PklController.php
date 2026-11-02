<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Controller;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\Kelas;
use App\Support\AcademicScope;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;

class PklController extends Controller
{
    public function index(Request $request)
    {
        $tahunAktif = TahunAjaran::where('is_active', true)->first();

        // Ambil daftar siswa yang sedang berstatus PKL (Terintegrasi Data Scoping)
        $query = Siswa::with(['kelas.konsentrasiKeahlian'])
            ->where('status', 'pkl');

        AcademicScope::applyToSiswa($query);

        $query->when($request->search, function ($q, $search) {
            $q->where(function ($sub) use ($search) {
                $sub->where('nama', 'like', "%{$search}%")
                    ->orWhere('nisn', 'like', "%{$search}%")
                    ->orWhere('nis', 'like', "%{$search}%")
                    ->orWhere('tempat_pkl', 'like', "%{$search}%");
            });
        });

        // Hanya tampilkan kelas Tingkat XI dan XII untuk penempatan PKL (Kelas X belum melaksanakan PKL)
        $kelasQuery = Kelas::with('konsentrasiKeahlian')
            ->whereIn('tingkat', ['XI', '11', 'XII', '12'])
            ->orderByRaw("CASE tingkat WHEN 'XI' THEN 1 WHEN 'XII' THEN 2 ELSE 3 END")
            ->orderBy('nama');

        AcademicScope::applyToKelas($kelasQuery);

        return Inertia::render('Akademik/Pkl/Index', [
            'tahunAjaranList' => TahunAjaran::orderBy('id', 'desc')->get(),
            'tahunAktif' => $tahunAktif,
            'kelasList' => $kelasQuery->get(),
            'pklList' => $query->latest()->paginate(10)->withQueryString(),
            'filters' => $request->only(['search']),
        ]);
    }

    /**
     * API untuk mencari siswa AKTIF Tingkat XI & XII saja (Siswa Kelas X dan Alumni otomatis disaring)
     */
    public function searchSiswaAktif(Request $request)
    {
        $search = $request->input('search');
        $kelasId = $request->input('kelas_id');

        $query = Siswa::query()
            ->where('status', 'aktif')
            ->whereHas('kelas', function ($kq) {
                $kq->whereIn('tingkat', ['XI', '11', 'XII', '12']);
            });

        AcademicScope::applyToSiswa($query);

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

        $siswa = $query->orderBy('nama')->take(20)->get(['id', 'nisn', 'nis', 'nama', 'jenis_kelamin', 'kelas_id', 'status']);

        return response()->json($siswa);
    }

    public function store(Request $request)
    {
        $request->validate([
            'siswa_ids' => 'required|array|min:1',
            'siswa_ids.*' => 'exists:siswas,id',
            'tempat_pkl' => 'required|string|max:255',
            'tanggal_mulai' => 'nullable|required_with:tanggal_selesai|date',
            'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal_mulai',
        ], [
            'tempat_pkl.required' => 'Nama tempat / instansi PKL wajib diisi.',
            'siswa_ids.required' => 'Pilih minimal 1 siswa aktif untuk didaftarkan PKL.',
            'tanggal_mulai.required_with' => 'Tanggal mulai wajib diisi jika tanggal selesai ditentukan.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai PKL tidak boleh lebih awal dari tanggal mulai PKL.',
        ]);

        DB::transaction(function () use ($request) {
            foreach ($request->siswa_ids as $siswaId) {
                // Hanya update siswa berstatus aktif dari Tingkat XI/XII yang berada dalam cakupan wewenang user
                $siswaQuery = Siswa::where('status', 'aktif')
                    ->whereHas('kelas', fn ($kq) => $kq->whereIn('tingkat', ['XI', '11', 'XII', '12']));
                AcademicScope::applyToSiswa($siswaQuery);
                $siswa = $siswaQuery->findOrFail($siswaId);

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
        $siswaQuery = Siswa::where('status', 'pkl');
        AcademicScope::applyToSiswa($siswaQuery);
        $siswa = $siswaQuery->findOrFail($id);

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