<?php

namespace App\Http\Controllers;

use App\Repositories\Contracts\AbsensiRepositoryInterface;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PemindaiController extends Controller
{
    public function __construct(
        protected AbsensiRepositoryInterface $absensiRepo
    ) {}

    public function index()
    {
        return Inertia::render('Pemindai/Index', [
            'statistikHariIni' => $this->absensiRepo->getStatistikHariIni(),
            'lastScanResult'   => null,
        ]);
    }

    public function prosesBarcode(Request $request)
    {
        $request->validate([
            'barcode_code' => ['required', 'string'],
            'tipe'         => ['required', 'in:masuk,pulang'],
        ]);

        $barcodeCode = trim($request->barcode_code);

        if ($request->tipe === 'masuk') {
            $result = $this->absensiRepo->catatBarcodeMasuk($barcodeCode);
        } else {
            $result = $this->absensiRepo->catatBarcodePulang($barcodeCode);
        }

        // Ambil statistik terbaru
        $statistik = $this->absensiRepo->getStatistikHariIni();

        // Kirim langsung sebagai props Inertia (Tanpa Session Flash)
        return Inertia::render('Pemindai/Index', [
            'statistikHariIni' => $statistik,
            'lastScanResult'   => [
                'success' => $result['success'] ?? false,
                'message' => $result['message'] ?? 'Proses selesai.',
                'data'    => $result['data'] ?? null,
            ],
        ]);
    }

    public function getStatistik()
    {
        return response()->json(
            $this->absensiRepo->getStatistikHariIni()
        );
    }
}