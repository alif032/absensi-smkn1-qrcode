<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Repositories\Contracts\AbsensiRepositoryInterface;
use App\Support\AcademicScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CatatanPulangController extends Controller
{
    public function __construct(
        protected AbsensiRepositoryInterface $absensiRepo
    ) {
    }

    public function index(Request $request): Response
    {
        $kelasQuery = Kelas::select('id', 'nama', 'tingkat')
            ->orderByRaw("CASE tingkat WHEN 'X' THEN 1 WHEN 'XI' THEN 2 WHEN 'XII' THEN 3 ELSE 4 END")
            ->orderBy('nama');

        AcademicScope::applyToKelas($kelasQuery);

        return Inertia::render('CatatanPulang/Index', [
            'catatanList' => $this->absensiRepo->getCatatanTidakAbsenPulang($request->all()),
            'kelases' => $kelasQuery->get(),
            'filters' => $request->only(['search', 'tanggal', 'kelas_id']),
        ]);
    }

    public function evaluasiManual(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tanggal' => ['nullable', 'date'],
        ]);

        $result = $this->absensiRepo->evaluasiPresensiHarian($validated['tanggal'] ?? null);

        Inertia::flash('toast', [
            'type' => $result['success'] ? 'success' : 'warning',
            'message' => $result['message'],
        ]);

        return back()->with($result['success'] ? 'success' : 'error', $result['message']);
    }
}