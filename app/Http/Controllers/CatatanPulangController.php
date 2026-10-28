<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Repositories\Contracts\AbsensiRepositoryInterface;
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
        return Inertia::render('CatatanPulang/Index', [
            'catatanList' => $this->absensiRepo->getCatatanTidakAbsenPulang($request->all()),
            'kelases' => Kelas::select('id', 'nama', 'tingkat')->orderBy('tingkat')->orderBy('nama')->get(),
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