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

    public function indexMasuk()
    {
        return Inertia::render('Pemindai/Masuk', [
            'statistikHariIni' => $this->absensiRepo->getStatistikHariIni(),
            'lastScanResult'   => null,
        ]);
    }

    public function prosesMasuk(Request $request)
    {
        $request->validate([
            'barcode_code' => ['required', 'string'],
        ]);

        $result = $this->absensiRepo->catatBarcodeMasuk(trim($request->barcode_code));
        $statistik = $this->absensiRepo->getStatistikHariIni();

        $payload = [
            'statistikHariIni' => $statistik,
            'lastScanResult'   => [
                'success' => $result['success'] ?? false,
                'message' => $result['message'] ?? 'Proses selesai.',
                'data'    => $result['data'] ?? null,
            ],
        ];

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return Inertia::render('Pemindai/Masuk', $payload);
    }

    public function indexPulang()
    {
        return Inertia::render('Pemindai/Pulang', [
            'statistikHariIni' => $this->absensiRepo->getStatistikHariIni(),
            'lastScanResult'   => null,
        ]);
    }

    public function prosesPulang(Request $request)
    {
        $request->validate([
            'barcode_code' => ['required', 'string'],
        ]);

        $result = $this->absensiRepo->catatBarcodePulang(trim($request->barcode_code));
        $statistik = $this->absensiRepo->getStatistikHariIni();

        $payload = [
            'statistikHariIni' => $statistik,
            'lastScanResult'   => [
                'success' => $result['success'] ?? false,
                'message' => $result['message'] ?? 'Proses selesai.',
                'data'    => $result['data'] ?? null,
            ],
        ];

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return Inertia::render('Pemindai/Pulang', $payload);
    }

    public function getStatistik()
    {
        return response()->json(
            $this->absensiRepo->getStatistikHariIni()
        );
    }
}