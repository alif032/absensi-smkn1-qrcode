<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Controller;
use App\Models\RiwayatKelasSiswa;
use App\Models\TahunAjaran;
use App\Models\Kelas;
use Illuminate\Http\Request;
use Inertia\Inertia;

class RiwayatKelasController extends Controller
{
    public function index(Request $request)
    {
        $tahunAktif = TahunAjaran::where('is_active', true)->first();

        return Inertia::render('Akademik/Riwayat/Index', [
            'tahunAjaranList' => TahunAjaran::all(),
            'tahunAktif' => $tahunAktif,
            'kelasList' => Kelas::all(),
            'riwayatList' => RiwayatKelasSiswa::with(['siswa', 'kelas', 'tahunAjaran'])
                ->when($request->tahun_ajaran_id, fn($q, $t) => $q->where('tahun_ajaran_id', $t))
                ->when($request->kelas_id, fn($q, $k) => $q->where('kelas_id', $k))
                ->latest()
                ->paginate(15),
        ]);
    }

    public function prosesKenaikan(Request $request)
    {
        $request->validate([
            'tahun_ajaran_id' => 'required|exists:tahun_ajarans,id',
            'kelas_tujuan_id' => 'required|exists:kelas,id',
            'siswa_ids' => 'required|array',
            'siswa_ids.*' => 'exists:siswas,id',
        ]);

        foreach ($request->siswa_ids as $siswaId) {
            // Update kelas di tabel utama siswa
            \App\Models\Siswa::where('id', $siswaId)->update([
                'kelas_id' => $request->kelas_tujuan_id
            ]);

            // Catat ke riwayat kelas siswa
            RiwayatKelasSiswa::create([
                'siswas_id' => $siswaId,
                'kelas_id' => $request->kelas_tujuan_id,
                'tahun_ajaran_id' => $request->tahun_ajaran_id,
                'status_semester' => 'aktif',
            ]);
        }

        return back()->with('success', 'Proses kenaikan/perpindahan kelas siswa berhasil disimpan.');
    }
}