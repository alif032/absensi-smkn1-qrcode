<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Repositories\Contracts\AbsensiRepositoryInterface;
use App\Exports\AbsensiExport;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class AbsensiController extends Controller
{
    public function __construct(
        protected AbsensiRepositoryInterface $absensiRepo
    ) {
    }

    public function index(Request $request)
    {
        return Inertia::render('Absensi/Index', [
            'absensiList' => $this->absensiRepo->getAbsensiHariIni($request->all()),
            'filters' => $request->only(['search', 'status']),
        ]);
    }

    public function getData(Request $request)
    {
        return response()->json(
            $this->absensiRepo->getAbsensiHariIni($request->all())
        );
    }

    public function updateStatusManual(Request $request)
    {
        $request->validate([
            'siswa_id'    => 'required|exists:siswas,id',
            'status'      => 'required|in:hadir,terlambat,izin,sakit,alpa',
            'alasan'      => 'nullable|string',
            'pulang_awal' => 'nullable|boolean',
        ]);

        $this->absensiRepo->updateStatusManual(
            (int) $request->siswa_id,
            (string) $request->status,
            $request->alasan,
            $request->boolean('pulang_awal')
        );

        return back()->with('success', 'Status absensi siswa berhasil diperbarui.');
    }

    public function exportExcel(Request $request)
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);

        $fileName = 'Rekap_Absensi_' . $request->start_date . '_sampai_' . $request->end_date . '.xlsx';

        return Excel::download(
            new AbsensiExport($request->start_date, $request->end_date),
            $fileName
        );
    }
}
