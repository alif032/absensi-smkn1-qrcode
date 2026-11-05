<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\RiwayatKelasSiswa;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Support\AcademicScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class RiwayatKelasController extends Controller
{
    public function index(Request $request)
    {
        $tahunAktif = TahunAjaran::where('is_active', true)->first()
            ?? TahunAjaran::orderBy('nama', 'desc')->first();

        // 1 BARIS = 1 SISWA AKTIF, lengkap dengan seluruh koleksi riwayat_kelas miliknya (X, XI, XII)
        $query = Siswa::with([
            'kelas.waliKelas',
            'kelas.konsentrasiKeahlian',
            'tahunAjaran',
            'riwayatKelas' => function ($rq) {
                $rq->with(['tahunAjaran', 'waliKelas', 'kelas'])
                    ->orderBy(
                        TahunAjaran::select('nama')
                            ->whereColumn('tahun_ajarans.id', 'riwayat_kelas_siswas.tahun_ajaran_id')
                            ->limit(1),
                        'asc'
                    );
            },
        ])->where('status', '!=', 'lulus');

        AcademicScope::applyToSiswa($query);

        $query->when($request->angkatan, fn ($q, $angk) => $q->where('angkatan', $angk))
            ->when($request->kelas_id, fn ($q, $kId) => $q->where('kelas_id', $kId))
            ->when($request->tahun_ajaran_id, function ($q, $tId) {
                $q->whereHas('riwayatKelas', fn ($rq) => $rq->where('tahun_ajaran_id', $tId));
            })
            ->when($request->status_pembelajaran, function ($q, $sp) {
                $q->whereHas('riwayatKelas', fn ($rq) => $rq->where('status_pembelajaran', $sp));
            })
            ->when($request->search, function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nama', 'like', "%{$search}%")
                        ->orWhere('nisn', 'like', "%{$search}%")
                        ->orWhere('nis', 'like', "%{$search}%")
                        ->orWhere('catatan_mutasi', 'like', "%{$search}%")
                        ->orWhereHas('riwayatKelas', function ($rq) use ($search) {
                            $rq->where('nama_kelas_snapshot', 'like', "%{$search}%")
                                ->orWhere('nama_wali_kelas_snapshot', 'like', "%{$search}%")
                                ->orWhere('catatan', 'like', "%{$search}%");
                        });
                });
            });

        $kelasQuery = Kelas::with(['konsentrasiKeahlian', 'waliKelas'])
            ->orderByRaw("CASE tingkat WHEN 'X' THEN 1 WHEN 'XI' THEN 2 WHEN 'XII' THEN 3 ELSE 4 END")
            ->orderBy('nama');

        AcademicScope::applyToKelas($kelasQuery);

        // Daftar angkatan unik
        $daftarAngkatanQuery = Siswa::query()
            ->where('status', '!=', 'lulus')
            ->whereNotNull('angkatan')
            ->where('angkatan', '!=', '');
        AcademicScope::applyToSiswa($daftarAngkatanQuery);
        $angkatanList = $daftarAngkatanQuery
            ->select('angkatan')
            ->distinct()
            ->orderByDesc('angkatan')
            ->pluck('angkatan');

        // Ringkasan Angkatan Siswa Tingkat XII yang siap diluluskan
        $kandidatXiiQuery = Siswa::query()
            ->whereIn('status', ['aktif', 'pkl'])
            ->whereHas('kelas', fn ($kq) => $kq->whereIn('tingkat', ['XII', '12']));
        AcademicScope::applyToSiswa($kandidatXiiQuery);

        $ringkasanAngkatanXII = $kandidatXiiQuery
            ->select('angkatan', DB::raw('COUNT(*) as total_siswa'))
            ->whereNotNull('angkatan')
            ->groupBy('angkatan')
            ->orderBy('angkatan', 'asc')
            ->get();

        return Inertia::render('Akademik/Riwayat/Index', [
            'tahunAjaranList'      => TahunAjaran::orderBy('nama', 'desc')->get(),
            'tahunAktif'           => $tahunAktif,
            'kelasList'            => $kelasQuery->get(),
            'angkatanList'         => $angkatanList,
            'ringkasanAngkatanXII' => $ringkasanAngkatanXII,
            'riwayatList'          => $query->orderBy('kelas_id')->orderBy('nama')->paginate(15)->withQueryString(),
            'filters'              => $request->only([
                'tahun_ajaran_id',
                'kelas_id',
                'angkatan',
                'status_pembelajaran',
                'search',
            ]),
        ]);
    }

    /**
     * Mengambil daftar siswa aktif/PKL pada kelas asal untuk modal Mutasi / Kenaikan Kelas.
     * Dilengkapi detektor 'sudah_dimutasi_masuk' untuk menangani rotasi kelas berantai (DPIB 1 -> 3, DPIB 3 -> 2).
     */
    public function getSiswaByKelas(Request $request)
    {
        $kelasId = $request->input('kelas_id');
        $tahunAjaranId = $request->input('tahun_ajaran_id')
            ?: TahunAjaran::where('is_active', true)->value('id');

        $kelasAsal = $kelasId && $kelasId !== 'semua' ? Kelas::find($kelasId) : null;

        $query = Siswa::with(['riwayatKelas' => function ($rq) use ($tahunAjaranId) {
            if ($tahunAjaranId) {
                $rq->where('tahun_ajaran_id', $tahunAjaranId);
            }
        }]);

        AcademicScope::applyToSiswa($query);

        if ($kelasAsal) {
            $query->where('kelas_id', $kelasAsal->id);
        }

        $siswa = $query->whereIn('status', ['aktif', 'pkl'])
            ->orderBy('nama')
            ->get()
            ->map(function (Siswa $s) use ($kelasAsal) {
                $riwayatPeriodeIni = $s->riwayatKelas->first();
                $catatanPeriodeIni = (string) ($riwayatPeriodeIni?->catatan ?? '');

                // Deteksi apakah siswa ini baru saja dipindahkan MASUK ke kelas ini pada tahun ajaran berjalan
                // (Contoh: baru dipindah dari DPIB 1 ke DPIB 3, sehingga saat memindahkan DPIB 3 ke DPIB 2 ia bisa dikecualikan)
                $sudahDimutasiMasuk = false;
                if ($kelasAsal && $catatanPeriodeIni !== '') {
                    $targetSuffix = ' ke ' . $kelasAsal->nama;
                    if (
                        str_contains($catatanPeriodeIni, $targetSuffix) &&
                        (str_starts_with($catatanPeriodeIni, 'Mutasi') ||
                         str_starts_with($catatanPeriodeIni, 'Naik kelas') ||
                         str_starts_with($catatanPeriodeIni, 'Tinggal kelas'))
                    ) {
                        $sudahDimutasiMasuk = true;
                    }
                }

                return [
                    'id'                   => $s->id,
                    'nisn'                 => $s->nisn,
                    'nis'                  => $s->nis,
                    'nama'                 => $s->nama,
                    'jenis_kelamin'        => $s->jenis_kelamin,
                    'kelas_id'             => $s->kelas_id,
                    'angkatan'             => $s->angkatan,
                    'status'               => $s->status,
                    'tempat_pkl'           => $s->tempat_pkl,
                    'catatan_mutasi'       => $s->catatan_mutasi,
                    'sudah_dimutasi_masuk' => $sudahDimutasiMasuk,
                    'info_mutasi'          => $sudahDimutasiMasuk ? $catatanPeriodeIni : null,
                ];
            });

        return response()->json($siswa);
    }

    /**
     * Mengambil daftar kandidat siswa Kelas XII untuk modal Kelulusan Massal per Angkatan.
     */
    public function getKandidatKelulusanAngkatan(Request $request)
    {
        $angkatan = $request->input('angkatan');

        $query = Siswa::with(['kelas.waliKelas'])
            ->whereIn('status', ['aktif', 'pkl'])
            ->whereHas('kelas', fn ($kq) => $kq->whereIn('tingkat', ['XII', '12']));

        AcademicScope::applyToSiswa($query);

        if (! empty($angkatan) && $angkatan !== 'semua_xii') {
            $query->where(function ($sub) use ($angkatan) {
                $sub->where('angkatan', $angkatan)
                    ->orWhere('angkatan', '<', $angkatan);
            });
        }

        $kandidat = $query
            ->orderBy('kelas_id')
            ->orderBy('nama')
            ->get()
            ->map(function (Siswa $s) use ($angkatan) {
                return [
                    'id'              => $s->id,
                    'nisn'            => $s->nisn,
                    'nis'             => $s->nis,
                    'nama'            => $s->nama,
                    'jenis_kelamin'   => $s->jenis_kelamin,
                    'angkatan'        => $s->angkatan,
                    'status'          => $s->status,
                    'tempat_pkl'      => $s->tempat_pkl,
                    'kelas_id'        => $s->kelas_id,
                    'kelas_nama'      => $s->kelas ? "{$s->kelas->tingkat} - {$s->kelas->nama}" : '-',
                    'wali_kelas_nama' => $s->kelas?->waliKelas?->nama ?? '-',
                    'catatan_mutasi'  => $s->catatan_mutasi,
                    'is_mengulang'    => ! empty($angkatan) && $angkatan !== 'semua_xii' && $s->angkatan !== $angkatan,
                ];
            });

        return response()->json($kandidat);
    }

    /**
     * Eksekusi Mutasi / Kenaikan Kelas / Tinggal Kelas per Rombel.
     */
    public function prosesKenaikan(Request $request)
    {
        $request->validate([
            'tahun_ajaran_id'     => 'required|exists:tahun_ajarans,id',
            'status_pembelajaran' => 'required|in:naik_kelas,tinggal_kelas,lulus',
            'kelas_asal_id'       => 'required|exists:kelas,id',
            'kelas_tujuan_id'     => 'required_if:status_pembelajaran,naik_kelas,tinggal_kelas|nullable|exists:kelas,id',
            'siswa_ids'           => 'required|array|min:1',
            'siswa_ids.*'         => 'exists:siswas,id',
            'catatan'             => 'nullable|string|max:500',
        ]);

        $kelasAsal = Kelas::with(['waliKelas', 'konsentrasiKeahlian'])->findOrFail($request->kelas_asal_id);
        $tahunAjaranTarget = TahunAjaran::findOrFail($request->tahun_ajaran_id);
        $statusPembelajaran = $request->status_pembelajaran;
        $tingkatAsal = strtoupper(trim($kelasAsal->tingkat));
        $kelasTujuan = null;

        if ($statusPembelajaran === 'lulus') {
            if (! in_array($tingkatAsal, ['XII', '12'], true)) {
                return back()->withErrors([
                    'kelas_asal_id' => "Hanya siswa Tingkat XII yang dapat diluluskan menjadi Alumni (Kelas asal yang dipilih masih Tingkat {$kelasAsal->tingkat}).",
                ]);
            }
        } else {
            $kelasTujuan = Kelas::with(['waliKelas', 'konsentrasiKeahlian'])->findOrFail($request->kelas_tujuan_id);
            $tingkatTujuan = strtoupper(trim($kelasTujuan->tingkat));

            if ($statusPembelajaran === 'naik_kelas') {
                $allowedNextTingkat = match ($tingkatAsal) {
                    'X', '10'  => ['XI', '11'],
                    'XI', '11' => ['XII', '12'],
                    default    => [],
                };

                if (empty($allowedNextTingkat)) {
                    return back()->withErrors([
                        'status_pembelajaran' => 'Siswa Tingkat XII tidak dapat naik kelas lagi. Gunakan aksi "Lulus" atau "Tinggal Kelas".',
                    ]);
                }

                if (! in_array($tingkatTujuan, $allowedNextTingkat, true)) {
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

        $request->attributes->set('skip_auto_riwayat_snapshot', true);

        DB::transaction(function () use ($request, $statusPembelajaran, $kelasAsal, $kelasTujuan, $tahunAjaranTarget) {
            foreach ($request->siswa_ids as $siswaId) {
                $siswaQuery = Siswa::with('kelas')
                    ->where('kelas_id', $kelasAsal->id)
                    ->whereIn('status', ['aktif', 'pkl']);
                AcademicScope::applyToSiswa($siswaQuery);

                $siswa = $siswaQuery->findOrFail($siswaId);
                $oldTahunId = $siswa->tahun_ajaran_id;

                if ($statusPembelajaran === 'naik_kelas') {
                    // 1. Finalisasi periode kelas lama (X / XI) menjadi 'naik_kelas'
                    $tahunAsalId = ($oldTahunId && (int) $oldTahunId !== (int) $tahunAjaranTarget->id)
                        ? (int) $oldTahunId
                        : (int) (RiwayatKelasSiswa::where('siswas_id', $siswa->id)
                            ->whereHas('tahunAjaran', fn ($tq) => $tq->where('nama', '<', $tahunAjaranTarget->nama))
                            ->orderBy(
                                TahunAjaran::select('nama')
                                    ->whereColumn('tahun_ajarans.id', 'riwayat_kelas_siswas.tahun_ajaran_id')
                                    ->limit(1),
                                'desc'
                            )
                            ->value('tahun_ajaran_id') ?: $oldTahunId);

                    if ($tahunAsalId && (int) $tahunAsalId !== (int) $tahunAjaranTarget->id) {
                        RiwayatKelasSiswa::finalisasiPeriodeLama(
                            $siswa->id,
                            (int) $tahunAsalId,
                            $kelasAsal,
                            'naik_kelas',
                            $request->catatan ?: "Naik kelas ke {$kelasTujuan->nama} pada T.A. {$tahunAjaranTarget->nama}"
                        );
                    }

                    // 2. Perbarui kelas aktif siswa ke kelas baru pada Tahun Ajaran baru
                    $siswa->update([
                        'kelas_id'            => $kelasTujuan->id,
                        'tahun_ajaran_id'     => $tahunAjaranTarget->id,
                        'status'              => 'aktif',
                        'tempat_pkl'          => null,
                        'tanggal_mulai_pkl'   => null,
                        'tanggal_selesai_pkl' => null,
                    ]);

                    // 3. Catat status di Tahun Ajaran baru yang sedang berjalan sebagai 'aktif' (Aktif di Kelas)
                    RiwayatKelasSiswa::simpanSnapshot(
                        $siswa->id,
                        (int) $tahunAjaranTarget->id,
                        $kelasTujuan,
                        'aktif',
                        null
                    );
                } elseif ($statusPembelajaran === 'tinggal_kelas') {
                    $isNewAcademicYear = $oldTahunId && (int) $oldTahunId !== (int) $tahunAjaranTarget->id;

                    if ($isNewAcademicYear) {
                        // Tinggal kelas lintas tahun ajaran: finalisasi tahun lama sebagai 'tinggal_kelas'
                        RiwayatKelasSiswa::finalisasiPeriodeLama(
                            $siswa->id,
                            (int) $oldTahunId,
                            $kelasAsal,
                            'tinggal_kelas',
                            $request->catatan ?: "Tinggal kelas di Tingkat {$kelasAsal->tingkat} pada akhir periode (Mengulang di {$kelasTujuan->nama})"
                        );

                        $catatanBaru = $request->catatan ?: "Mengulang pembelajaran di Tingkat {$kelasTujuan->tingkat} ({$kelasTujuan->nama}) pada T.A. {$tahunAjaranTarget->nama}";

                        $siswa->update([
                            'kelas_id'            => $kelasTujuan->id,
                            'tahun_ajaran_id'     => $tahunAjaranTarget->id,
                            'status'              => 'aktif',
                            'catatan_mutasi'      => $catatanBaru,
                            'tempat_pkl'          => null,
                            'tanggal_mulai_pkl'   => null,
                            'tanggal_selesai_pkl' => null,
                        ]);

                        RiwayatKelasSiswa::simpanSnapshot(
                            $siswa->id,
                            (int) $tahunAjaranTarget->id,
                            $kelasTujuan,
                            'aktif',
                            $catatanBaru
                        );
                    } else {
                        // Perombakan / mutasi rombel setara di tahun ajaran yang sama (misal DPIB 1 -> DPIB 3)
                        $catatanRotasi = $request->catatan ?: (
                            $kelasAsal->id !== $kelasTujuan->id
                                ? "Mutasi rombel setara dari {$kelasAsal->nama} ke {$kelasTujuan->nama}"
                                : "Tinggal kelas / mengulang di {$kelasTujuan->nama} pada T.A. {$tahunAjaranTarget->nama}"
                        );

                        $statusRow = $kelasAsal->id !== $kelasTujuan->id ? 'aktif' : 'tinggal_kelas';

                        $siswa->update([
                            'kelas_id'            => $kelasTujuan->id,
                            'tahun_ajaran_id'     => $tahunAjaranTarget->id,
                            'status'              => 'aktif',
                            'catatan_mutasi'      => $kelasAsal->id === $kelasTujuan->id ? $catatanRotasi : $siswa->catatan_mutasi,
                            'tempat_pkl'          => null,
                            'tanggal_mulai_pkl'   => null,
                            'tanggal_selesai_pkl' => null,
                        ]);

                        RiwayatKelasSiswa::simpanSnapshot(
                            $siswa->id,
                            (int) $tahunAjaranTarget->id,
                            $kelasTujuan,
                            $statusRow,
                            $catatanRotasi
                        );
                    }
                } elseif ($statusPembelajaran === 'lulus') {
                    $catatanLulus = $request->catatan ?: "Dinyatakan Lulus dari {$kelasAsal->nama} pada T.A. {$tahunAjaranTarget->nama}";

                    $siswa->update([
                        'tahun_ajaran_id'     => $tahunAjaranTarget->id,
                        'status'              => 'lulus',
                        'tempat_pkl'          => null,
                        'tanggal_mulai_pkl'   => null,
                        'tanggal_selesai_pkl' => null,
                    ]);

                    RiwayatKelasSiswa::simpanSnapshot(
                        $siswa->id,
                        (int) $tahunAjaranTarget->id,
                        $kelasAsal,
                        'lulus',
                        $catatanLulus
                    );
                }
            }
        });

        return back()->with('success', 'Proses mutasi, kenaikan kelas, atau kelulusan berhasil disimpan beserta snapshot Wali Kelas.');
    }

    /**
     * Eksekusi Kelulusan Massal per Angkatan (Cohort).
     * Mendukung pemilihan kelas baru ('kelas_mengulang_map') bagi siswa yang ditahan/tidak lulus (misal pindah dari XII DPIB 1 ke XII DPIB 2).
     */
    public function prosesKelulusanAngkatan(Request $request)
    {
        $validated = $request->validate([
            'tahun_ajaran_id'       => 'required|exists:tahun_ajarans,id',
            'angkatan'              => 'required|string|max:20',
            'siswa_ids'             => 'required|array|min:1',
            'siswa_ids.*'           => 'exists:siswas,id',
            'kelas_mengulang_map'   => 'nullable|array',
            'kelas_mengulang_map.*' => 'nullable|exists:kelas,id',
        ]);

        $tahunAjaranTarget = TahunAjaran::findOrFail($validated['tahun_ajaran_id']);
        $angkatan = $validated['angkatan'];
        $checkedIds = array_map('intval', $validated['siswa_ids']);
        $kelasMengulangMap = $validated['kelas_mengulang_map'] ?? [];

        $allCohortXiiQuery = Siswa::with(['kelas.waliKelas', 'kelas.konsentrasiKeahlian'])
            ->whereIn('status', ['aktif', 'pkl'])
            ->whereHas('kelas', fn ($kq) => $kq->whereIn('tingkat', ['XII', '12']));

        AcademicScope::applyToSiswa($allCohortXiiQuery);

        if ($angkatan !== 'semua_xii') {
            $allCohortXiiQuery->where(function ($sub) use ($angkatan) {
                $sub->where('angkatan', $angkatan)
                    ->orWhere('angkatan', '<', $angkatan);
            });
        }

        $allCandidates = $allCohortXiiQuery->get();

        if ($allCandidates->isEmpty()) {
            return back()->withErrors([
                'angkatan' => "Tidak ditemukan siswa aktif Tingkat XII pada Angkatan {$angkatan}.",
            ]);
        }

        $request->attributes->set('skip_auto_riwayat_snapshot', true);

        $jumlahLulus = 0;
        $jumlahDitahan = 0;

        DB::transaction(function () use ($allCandidates, $checkedIds, $kelasMengulangMap, $tahunAjaranTarget, $angkatan, &$jumlahLulus, &$jumlahDitahan) {
            foreach ($allCandidates as $siswa) {
                if (in_array((int) $siswa->id, $checkedIds, true)) {
                    // 1. Siswa dicentang -> Lulus Resmi ke Buku Induk Alumni (pertahankan histori tempat_pkl jika ada)
                    $siswa->update([
                        'tahun_ajaran_id' => $tahunAjaranTarget->id,
                        'status'          => 'lulus',
                    ]);

                    RiwayatKelasSiswa::simpanSnapshot(
                        $siswa->id,
                        (int) $tahunAjaranTarget->id,
                        $siswa->kelas,
                        'lulus',
                        "Lulus bersama Angkatan {$siswa->angkatan} pada T.A. {$tahunAjaranTarget->nama}"
                    );

                    $jumlahLulus++;
                } else {
                    // 2. Siswa di-uncheck -> Ditahan / Tidak Lulus (Dapat tetap di kelas XII semula atau pindah ke kelas XII lain)
                    $kelasLama = $siswa->kelas;
                    $targetKelasMengulangId = $kelasMengulangMap[$siswa->id] ?? $siswa->kelas_id;
                    $kelasMengulang = $kelasLama;

                    if ($targetKelasMengulangId && (int) $targetKelasMengulangId !== (int) $siswa->kelas_id) {
                        $kandidatKelasBaru = Kelas::with(['waliKelas', 'konsentrasiKeahlian'])->find($targetKelasMengulangId);
                        if ($kandidatKelasBaru && in_array(strtoupper(trim($kandidatKelasBaru->tingkat)), ['XII', '12'], true)) {
                            $kelasMengulang = $kandidatKelasBaru;
                        }
                    }

                    $infoKelasMengulang = ($kelasMengulang && $kelasLama && $kelasMengulang->id !== $kelasLama->id)
                        ? "mengulang di Tingkat XII (Pindah dari {$kelasLama->nama} ke {$kelasMengulang->nama})"
                        : "mengulang di Tingkat XII ({$kelasMengulang?->nama})";

                    $catatanDitahan = "Ditahan / belum lulus pada kelulusan Angkatan {$angkatan} (T.A. {$tahunAjaranTarget->nama}) — {$infoKelasMengulang}.";

                    $siswa->update([
                        'kelas_id'        => $kelasMengulang ? $kelasMengulang->id : $siswa->kelas_id,
                        'tahun_ajaran_id' => $tahunAjaranTarget->id,
                        'status'          => 'aktif',
                        'catatan_mutasi'  => $catatanDitahan,
                    ]);

                    RiwayatKelasSiswa::simpanSnapshot(
                        $siswa->id,
                        (int) $tahunAjaranTarget->id,
                        $kelasMengulang,
                        'tinggal_kelas',
                        $catatanDitahan
                    );

                    $jumlahDitahan++;
                }
            }
        });

        $infoTambahan = $jumlahDitahan > 0
            ? " ({$jumlahDitahan} siswa yang tidak dicentang otomatis dicatat Tinggal Kelas / Mengulang di Tingkat XII)."
            : '.';

        return back()->with(
            'success',
            "Kelulusan Massal Angkatan {$angkatan} berhasil: {$jumlahLulus} siswa resmi dipindahkan ke Buku Induk Alumni{$infoTambahan}"
        );
    }

    /**
     * Memperbarui catatan pada baris riwayat_kelas_siswas dan menyinkronkannya ke catatan_mutasi siswa.
     */
    public function updateCatatan(Request $request, int $id)
    {
        $validated = $request->validate([
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $riwayat = RiwayatKelasSiswa::with('siswa')->findOrFail($id);

        if ($riwayat->siswa && ! AcademicScope::canEditSiswa($riwayat->siswa->id)) {
            abort(403, 'Anda tidak memiliki izin untuk mengubah catatan riwayat siswa ini.');
        }

        $riwayat->update([
            'catatan' => $validated['catatan'] ?: null,
        ]);

        if ($riwayat->siswa) {
            $riwayat->siswa->update([
                'catatan_mutasi' => $validated['catatan'] ?: null,
            ]);
        }

        return back()->with('success', 'Catatan riwayat & mutasi siswa berhasil diperbarui.');
    }
}