<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterImporRequest;
use App\Repositories\Contracts\SiswaRepositoryInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MasterImporController extends Controller
{
    public function __construct(
        protected SiswaRepositoryInterface $siswaRepo
    ) {
    }

    public function index(): Response
    {
        return Inertia::render('MasterImpor/Index');
    }

    public function prosesImpor(MasterImporRequest $request): RedirectResponse
    {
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

            $detailPesan = "Impor Selesai! Berhasil memproses {$totalSiswa} Data Siswa, {$totalProgram} Konsentrasi ({$totalRombel} Kelas/Rombel)"
                . ($totalPegawai > 0 ? ", serta mendeteksi {$totalPegawai} baris Data Pegawai." : ".");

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