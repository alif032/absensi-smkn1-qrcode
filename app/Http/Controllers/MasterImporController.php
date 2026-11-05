<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterImporRequest;
use App\Models\Kelas;
use App\Models\RiwayatKelasSiswa;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Repositories\Contracts\SiswaRepositoryInterface;
use App\Services\Akademik\CohortSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MasterImporController extends Controller
{
    public function __construct(
        protected SiswaRepositoryInterface $siswaRepo
    ) {
    }

    public function index(): Response
    {
        $tahunAktif = TahunAjaran::where('is_active', true)->first()
            ?? TahunAjaran::orderByDesc('id')->first();

        // Cek apakah ada siswa Tingkat XII aktif yang belum diputuskan kelulusan/tinggal kelasnya
        $xiiBelumDievaluasiCount = 0;
        $angkatanXiiTertahan = null;

        if ($tahunAktif) {
            $xiiQuery = Siswa::whereIn('status', ['aktif', 'pkl'])
                ->whereHas('kelas', fn ($q) => $q->whereIn('tingkat', ['XII', '12']))
                ->whereDoesntHave('riwayatKelas', function ($rq) use ($tahunAktif) {
                    $rq->where('tahun_ajaran_id', $tahunAktif->id)
                        ->whereIn('status_pembelajaran', ['lulus', 'tinggal_kelas']);
                });

            $xiiBelumDievaluasiCount = (clone $xiiQuery)->count();
            if ($xiiBelumDievaluasiCount > 0) {
                $angkatanXiiTertahan = (clone $xiiQuery)->whereNotNull('angkatan')->value('angkatan');
            }
        }

        return Inertia::render('MasterImpor/Index', [
            'tahunAktif'               => $tahunAktif,
            'totalSiswaExisting'       => Siswa::count(),
            'xiiBelumDievaluasiCount'  => $xiiBelumDievaluasiCount,
            'angkatanXiiTertahan'      => $angkatanXiiTertahan,
        ]);
    }

    public function prosesImpor(MasterImporRequest $request): RedirectResponse
    {
        // Naikkan batas waktu eksekusi untuk pemrosesan ribuan baris Excel
        set_time_limit(300);
        CohortSyncService::flushCache();

        $filesToProcess = [
            $request->file('file_gabungan'),
            $request->file('file_program'),
            $request->file('file_siswa'),
            $request->file('file_pegawai'),
        ];

        $processedFiles = 0;
        $totalProgram = 0;
        $totalRombel = 0;
        $totalSiswa = 0;
        $totalPegawai = 0;
        $anomalies = [];

        try {
            foreach ($filesToProcess as $file) {
                if ($file && $file->isValid()) {
                    $summary = $this->siswaRepo->importWorkbookFile($file);
                    $totalProgram += $summary['program_count'];
                    $totalRombel = $summary['rombel_count'];
                    $totalSiswa += $summary['siswa_count'];
                    $totalPegawai += $summary['pegawai_count'];
                    $anomalies = array_merge($anomalies, $summary['anomalies'] ?? []);
                    $processedFiles++;
                }
            }

            if ($processedFiles === 0) {
                $msg = 'Silakan pilih minimal 1 file Excel (.xlsx / .xls / .csv) terlebih dahulu.';
                Inertia::flash('toast', ['type' => 'error', 'message' => $msg]);
                return back()->with('error', $msg);
            }

            if ($totalProgram === 0 && $totalSiswa === 0 && $totalPegawai === 0) {
                $msg = 'File berhasil dibaca, tetapi tidak ditemukan kolom header yang cocok.';
                Inertia::flash('toast', ['type' => 'error', 'message' => $msg]);
                return back()->with('error', $msg);
            }

            $tahunAktif = CohortSyncService::getActiveTahunAjaran();
            $labelTa = $tahunAktif ? " pada Tahun Ajaran Aktif {$tahunAktif->nama}" : '';

            $detailPesan = "Impor Selesai{$labelTa}! Berhasil memproses {$totalSiswa} Data Siswa, {$totalProgram} Konsentrasi ({$totalRombel} Kelas/Rombel)"
                . ($totalPegawai > 0 ? ", serta mendeteksi {$totalPegawai} baris Data Pegawai." : '.');

            Inertia::flash('toast', ['type' => 'success', 'message' => $detailPesan]);

            return back()
                ->with('success', $detailPesan)
                ->with('import_summary', [
                    'siswa'     => $totalSiswa,
                    'program'   => $totalProgram,
                    'rombel'    => $totalRombel,
                    'pegawai'   => $totalPegawai,
                    'anomalies' => $anomalies,
                ]);
        } catch (\Throwable $e) {
            $errMsg = 'Gagal memproses file Excel: ' . $e->getMessage();
            Inertia::flash('toast', ['type' => 'error', 'message' => $errMsg]);
            return back()->with('error', $errMsg);
        }
    }

    /**
     * Generator File Excel Simulasi Kenaikan Kelas untuk Pengujian.
     * Otomatis mengkloning siswa aktif saat ini:
     * - Siswa Kelas X dinaikkan menjadi Kelas XI
     * - Siswa Kelas XI dinaikkan menjadi Kelas XII
     * - Siswa Kelas XII yang ditahan (tinggal kelas) tetap di Kelas XII
     * - Menyisipkan 3 sampel Siswa Kelas X Baru & 2 sampel Siswa Pindahan Kelas XI
     */
    public function unduhSimulasiKenaikan(): StreamedResponse|RedirectResponse
    {
        $siswas = Siswa::with('kelas')
            ->whereIn('status', ['aktif', 'pkl'])
            ->orderBy('kelas_id')
            ->orderBy('nama')
            ->get();

        if ($siswas->isEmpty()) {
            return back()->with('error', 'Belum ada data siswa aktif di database untuk dibuatkan file simulasi.');
        }

        $allKelas = Kelas::orderBy('nama')->get();
        $sampleKelasX = $allKelas->first(fn ($k) => in_array(strtoupper($k->tingkat), ['X', '10'], true))?->nama ?? 'X DPIB 1';
        $sampleKelasXI = $allKelas->first(fn ($k) => in_array(strtoupper($k->tingkat), ['XI', '11'], true))?->nama ?? 'XI DPIB 1';

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Siswa');

        // Header Kolom Standar Impor
        $headers = ['NO', 'NIS', 'NISN', 'NAMA', 'L/P', 'TEMPAT LAHIR', 'TANGGAL LAHIR', 'AGAMA', 'KELAS'];
        $sheet->fromArray([$headers], null, 'A1');

        $rows = [];
        $no = 1;

        foreach ($siswas as $s) {
            $namaKelasLama = trim((string) ($s->kelas?->nama ?? 'X DPIB 1'));
            $tingkatLama = strtoupper(trim((string) ($s->kelas?->tingkat ?? 'X')));

            // Konversi nama rombel naik 1 tingkat (X -> XI, XI -> XII, sedangkan XII yang ditahan tetap XII)
            if (in_array($tingkatLama, ['X', '10'], true)) {
                $namaKelasBaru = preg_replace('/^(X|10)\b/i', 'XI', $namaKelasLama) ?: ('XI ' . $namaKelasLama);
            } elseif (in_array($tingkatLama, ['XI', '11'], true)) {
                $namaKelasBaru = preg_replace('/^(XI|11)\b/i', 'XII', $namaKelasLama) ?: ('XII ' . $namaKelasLama);
            } else {
                // Siswa Kelas XII yang masih aktif (karena ditahan/mengulang) tetap di Kelas XII
                $namaKelasBaru = $namaKelasLama;
            }

            $rows[] = [
                $no++,
                $s->nis,
                $s->nisn,
                $s->nama,
                $s->jenis_kelamin,
                $s->tempat_lahir,
                $s->tanggal_lahir ? substr((string) $s->tanggal_lahir, 0, 10) : '2009-05-10',
                $s->agama,
                $namaKelasBaru,
            ];
        }

        // Tambahkan 3 Sampel Siswa Baru Kelas X (untuk uji injeksi angkatan baru)
        $randSuffix = rand(100, 999);
        $sampleNewStudents = [
            ["9901{$randSuffix}", "009901{$randSuffix}", 'BIMA PRATAMA (SIMULASI SISWA BARU X)', 'L', 'KARAWANG', '2011-03-15', 'ISLAM', $sampleKelasX],
            ["9902{$randSuffix}", "009902{$randSuffix}", 'CITRA LESTARI (SIMULASI SISWA BARU X)', 'P', 'KARAWANG', '2011-07-22', 'ISLAM', $sampleKelasX],
            // Tambahkan 2 Sampel Siswa Pindahan yang langsung masuk di Kelas XI tanpa riwayat Kelas X
            ["9903{$randSuffix}", "009903{$randSuffix}", 'DIMAS ADITYA (SIMULASI PINDAHAN XI)', 'L', 'BANDUNG', '2010-01-12', 'ISLAM', $sampleKelasXI],
            ["9904{$randSuffix}", "009904{$randSuffix}", 'EKA PUTRI (SIMULASI PINDAHAN XI)', 'P', 'BEKASI', '2010-09-05', 'ISLAM', $sampleKelasXI],
        ];

        foreach ($sampleNewStudents as $sample) {
            $rows[] = array_merge([$no++], $sample);
        }

        $sheet->fromArray($rows, null, 'A2');

        $fileName = 'Simulasi_Kenaikan_Kelas_TA_Baru_' . date('Ymd_His') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Menghapus seluruh data hasil impor (Siswa, Rombel, Jurusan) dengan konfirmasi frasa keamanan.
     */
    public function resetData(Request $request): RedirectResponse
    {
        $request->validate([
            'konfirmasi' => ['required', 'string', 'in:RESET DATA MASTER'],
        ], [
            'konfirmasi.in' => 'Ketik kalimat konfirmasi "RESET DATA MASTER" (huruf kapital) dengan benar.',
        ]);

        $this->siswaRepo->resetMasterData();

        $msg = 'Seluruh data Siswa, Kelas/Rombel, dan Program/Konsentrasi Keahlian berhasil dikosongkan. Silakan impor ulang.';
        Inertia::flash('toast', ['type' => 'success', 'message' => $msg]);

        return back()->with('success', $msg);
    }
}