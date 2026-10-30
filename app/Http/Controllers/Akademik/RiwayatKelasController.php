<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Controller;
use App\Models\RiwayatKelasSiswa;
use App\Models\TahunAjaran;
use App\Models\Kelas;
use App\Models\Siswa;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;

class RiwayatKelasController extends Controller
{
    public function index(Request $request)
    {
        $tahunAktif = TahunAjaran::where('is_active', true)->first();

        $query = RiwayatKelasSiswa::with(['siswa.kelas', 'kelas', 'tahunAjaran'])
            // HANYA TAMPILKAN SISWA YANG BELUM LULUS (status siswa aktif/selain lulus di tabel siswas)
            ->whereHas('siswa', function($q) {
                $q->where('status', '!=', 'lulus');
            })
            ->when($request->tahun_ajaran_id, fn($q, $t) => $q->where('tahun_ajaran_id', $t))
            ->when($request->kelas_id, fn($q, $k) => $q->where('kelas_id', $k))
            ->when($request->search, function($q, $search) {
                $q->whereHas('siswa', function($sub) use ($search) {
                    $sub->where('nama', 'like', "%{$search}%")
                        ->orWhere('nisn', 'like', "%{$search}%");
                });
            });

        return Inertia::render('Akademik/Riwayat/Index', [
            'tahunAjaranList' => TahunAjaran::all(),
            'tahunAktif' => $tahunAktif,
            'kelasList' => Kelas::with('konsentrasiKeahlian')->get(),
            'riwayatList' => $query->latest()->paginate(15)->withQueryString(),
            'filters' => $request->only(['tahun_ajaran_id', 'kelas_id', 'search']),
        ]);
    }

    public function getSiswaByKelas(Request $request)
    {
        $kelasId = $request->input('kelas_id');
        $query = Siswa::query();

        if (!empty($kelasId) && $kelasId !== 'semua') {
            $query->where('kelas_id', $kelasId);
        }

        // Hanya ambil siswa aktif dan pastikan yang statusnya bukan lulus
        $siswa = $query->where('status', 'aktif')
            ->get(['id', 'nisn', 'nama', 'jenis_kelamin', 'kelas_id', 'status']);

        return response()->json($siswa);
    }

    public function prosesKenaikan(Request $request)
    {
        $request->validate([
            'tahun_ajaran_id' => 'required|exists:tahun_ajarans,id',
            'status_pembelajaran' => 'required|in:naik_kelas,lulus',
            'kelas_tujuan_id' => 'required_if:status_pembelajaran,naik_kelas|nullable|exists:kelas,id',
            'kelas_asal_id' => 'required|exists:kelas,id',
            'siswa_ids' => 'required|array',
            'siswa_ids.*' => 'exists:siswas,id',
        ]);

        DB::transaction(function () use ($request) {
            foreach ($request->siswa_ids as $siswaId) {
                $siswa = Siswa::with('kelas')->findOrFail($siswaId);
                
                $statusPembelajaran = $request->status_pembelajaran;
                $kelasTujuanId = $request->kelas_tujuan_id;

                if ($statusPembelajaran === 'naik_kelas') {
                    // Update data siswa ke kelas baru
                    $siswa->update([
                        'kelas_id' => $kelasTujuanId,
                        'status' => 'aktif'
                    ]);

                    // Hapus riwayat lama di tahun ajaran ini jika ada, lalu buat baru
                    RiwayatKelasSiswa::where('siswas_id', $siswaId)
                        ->where('tahun_ajaran_id', $request->tahun_ajaran_id)
                        ->delete();

                    RiwayatKelasSiswa::create([
                        'siswas_id' => $siswaId,
                        'tahun_ajaran_id' => $request->tahun_ajaran_id,
                        'kelas_id' => $kelasTujuanId,
                        'status_pembelajaran' => 'naik_kelas',
                    ]);
                } 
                elseif ($statusPembelajaran === 'lulus') {
                    // 1. Update status siswa utama menjadi 'lulus'
                    $siswa->update([
                        'status' => 'lulus'
                    ]);

                    // 2. Hapus riwayat lama pada tahun ajaran kelulusan ini agar bebas dari konflik unique constraint
                    RiwayatKelasSiswa::where('siswas_id', $siswaId)
                        ->where('tahun_ajaran_id', $request->tahun_ajaran_id)
                        ->delete();

                    // 3. Masukkan rekam jejak kelulusan yang baru secara bersih
                    RiwayatKelasSiswa::create([
                        'siswas_id' => $siswaId,
                        'tahun_ajaran_id' => $request->tahun_ajaran_id,
                        'kelas_id' => $siswa->kelas_id,
                        'status_pembelajaran' => 'lulus',
                    ]);
                }
            }
        });

        return back()->with('success', 'Proses mutasi atau kelulusan berhasil dijalankan dengan sukses.');
    }
}