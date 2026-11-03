<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Controller;
use App\Models\RiwayatKelasSiswa;
use App\Models\TahunAjaran;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Support\AcademicScope;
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
            ->whereHas('siswa', function ($q) {
                $q->where('status', '!=', 'lulus');
                AcademicScope::applyToSiswa($q);
            })
            ->when($request->tahun_ajaran_id, fn($q, $t) => $q->where('tahun_ajaran_id', $t))
            ->when($request->kelas_id, fn($q, $k) => $q->where('kelas_id', $k))
            ->when($request->search, function ($q, $search) {
                $q->whereHas('siswa', function ($sub) use ($search) {
                    $sub->where('nama', 'like', "%{$search}%")
                        ->orWhere('nisn', 'like', "%{$search}%");
                });
            });

        $kelasQuery = Kelas::with('konsentrasiKeahlian')
            ->orderByRaw("CASE tingkat WHEN 'X' THEN 1 WHEN 'XI' THEN 2 WHEN 'XII' THEN 3 ELSE 4 END")
            ->orderBy('nama');

        AcademicScope::applyToKelas($kelasQuery);

        return Inertia::render('Akademik/Riwayat/Index', [
            'tahunAjaranList' => TahunAjaran::orderBy('id', 'desc')->get(),
            'tahunAktif' => $tahunAktif,
            'kelasList' => $kelasQuery->get(),
            'riwayatList' => $query->latest()->paginate(15)->withQueryString(),
            'filters' => $request->only(['tahun_ajaran_id', 'kelas_id', 'search']),
        ]);
    }

    public function getSiswaByKelas(Request $request)
    {
        $kelasId = $request->input('kelas_id');
        $query = Siswa::query();

        AcademicScope::applyToSiswa($query);

        if (!empty($kelasId) && $kelasId !== 'semua') {
            $query->where('kelas_id', $kelasId);
        }

        // Ambil siswa aktif atau yang telah selesai PKL di kelas tersebut (bukan lulus/pindah/keluar)
        $siswa = $query->whereIn('status', ['aktif', 'pkl'])
            ->orderBy('nama')
            ->get(['id', 'nisn', 'nama', 'jenis_kelamin', 'kelas_id', 'status']);

        return response()->json($siswa);
    }

    public function prosesKenaikan(Request $request)
    {
        $request->validate([
            'tahun_ajaran_id' => 'required|exists:tahun_ajarans,id',
            'status_pembelajaran' => 'required|in:naik_kelas,tinggal_kelas,lulus',
            'kelas_asal_id' => 'required|exists:kelas,id',
            'kelas_tujuan_id' => 'required_if:status_pembelajaran,naik_kelas,tinggal_kelas|nullable|exists:kelas,id',
            'siswa_ids' => 'required|array|min:1',
            'siswa_ids.*' => 'exists:siswas,id',
        ]);

        $kelasAsal = Kelas::findOrFail($request->kelas_asal_id);
        $statusPembelajaran = $request->status_pembelajaran;
        $tingkatAsal = strtoupper(trim($kelasAsal->tingkat));

        // 1. Validasi Aturan Jenjang Akademik SMK
        if ($statusPembelajaran === 'lulus') {
            if (!in_array($tingkatAsal, ['XII', '12'], true)) {
                return back()->withErrors([
                    'kelas_asal_id' => "Hanya siswa Tingkat XII yang dapat diluluskan menjadi Alumni (Kelas asal yang dipilih masih Tingkat {$kelasAsal->tingkat}).",
                ]);
            }
        } else {
            $kelasTujuan = Kelas::findOrFail($request->kelas_tujuan_id);
            $tingkatTujuan = strtoupper(trim($kelasTujuan->tingkat));

            if ($statusPembelajaran === 'naik_kelas') {
                $allowedNextTingkat = match ($tingkatAsal) {
                    'X', '10'  => ['XI', '11'],
                    'XI', '11' => ['XII', '12'],
                    default    => [],
                };

                if (empty($allowedNextTingkat)) {
                    return back()->withErrors([
                        'status_pembelajaran' => 'Siswa Tingkat XII tidak dapat naik kelas lagi. Gunakan aksi "Lulus (Pindah ke Buku Induk Alumni)" atau "Tinggal Kelas".',
                    ]);
                }

                if (!in_array($tingkatTujuan, $allowedNextTingkat, true)) {
                    $targetLabel = $allowedNextTingkat[0];
                    return back()->withErrors([
                        'kelas_tujuan_id' => "Kenaikan kelas tidak valid: Siswa dari Tingkat {$tingkatAsal} ({$kelasAsal->nama}) wajib naik ke kelas Tingkat {$targetLabel}, bukan Tingkat {$tingkatTujuan} ({$kelasTujuan->nama}).",
                    ]);
                }
            } elseif ($statusPembelajaran === 'tinggal_kelas') {
                if ($tingkatTujuan !== $tingkatAsal) {
                    return back()->withErrors([
                        'kelas_tujuan_id' => "Untuk aksi Tinggal Kelas / Mutasi Rombel Setara, kelas tujuan harus berada di tingkat yang sama (Tingkat {$tingkatAsal}).",
                    ]);
                }
            }
        }

        DB::transaction(function () use ($request, $statusPembelajaran, $kelasAsal) {
            foreach ($request->siswa_ids as $siswaId) {
                // Pastikan siswa benar-benar anggota dari kelas asal yang dipilih dan berstatus aktif/pkl
                $siswaQuery = Siswa::with('kelas')
                    ->where('kelas_id', $kelasAsal->id)
                    ->whereIn('status', ['aktif', 'pkl']);
                AcademicScope::applyToSiswa($siswaQuery);

                $siswa = $siswaQuery->findOrFail($siswaId);
                $kelasTujuanId = $request->kelas_tujuan_id;

                if (in_array($statusPembelajaran, ['naik_kelas', 'tinggal_kelas'], true)) {
                    // Update data siswa ke kelas tujuan & bersihkan atribut PKL lama jika ada
                    $siswa->update([
                        'kelas_id' => $kelasTujuanId,
                        'status' => 'aktif',
                        'tempat_pkl' => null,
                        'tanggal_mulai_pkl' => null,
                        'tanggal_selesai_pkl' => null,
                    ]);

                    // Hapus riwayat lama di tahun ajaran ini jika ada, lalu buat baru
                    RiwayatKelasSiswa::where('siswas_id', $siswaId)
                        ->where('tahun_ajaran_id', $request->tahun_ajaran_id)
                        ->delete();

                    RiwayatKelasSiswa::create([
                        'siswas_id' => $siswaId,
                        'tahun_ajaran_id' => $request->tahun_ajaran_id,
                        'kelas_id' => $kelasTujuanId,
                        'status_pembelajaran' => $statusPembelajaran,
                    ]);
                } elseif ($statusPembelajaran === 'lulus') {
                    // 1. Update status siswa utama menjadi 'lulus' & bersihkan atribut PKL
                    $siswa->update([
                        'status' => 'lulus',
                        'tempat_pkl' => null,
                        'tanggal_mulai_pkl' => null,
                        'tanggal_selesai_pkl' => null,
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

        return back()->with('success', 'Proses mutasi, kenaikan kelas, atau kelulusan berhasil dijalankan dengan sukses.');
    }
}