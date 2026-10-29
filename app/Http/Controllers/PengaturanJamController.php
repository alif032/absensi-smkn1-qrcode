<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Repositories\Contracts\JamOperasionalRepositoryInterface;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PengaturanJamController extends Controller
{
    public function __construct(
        protected JamOperasionalRepositoryInterface $jamRepo
    ) {}

    public function index()
    {
        $pengaturan = $this->jamRepo->getPengaturan();

        return Inertia::render('PengaturanJam/Index', [
            'pengaturan' => [
                'jam_masuk' => date('H:i', strtotime($pengaturan->jam_masuk)),
                'jam_pulang' => date('H:i', strtotime($pengaturan->jam_pulang)),
                'jam_batas_pulang' => date('H:i', strtotime($pengaturan->jam_batas_pulang)),
                'jam_evaluasi' => date('H:i', strtotime($pengaturan->jam_evaluasi ?? '22:00:00')),
                'toleransi_terlambat_menit' => (int) $pengaturan->toleransi_terlambat_menit,
            ]
        ]);
    }

    public function updateRules(Request $request)
    {
        $request->validate([
            'jam_masuk' => 'required|date_format:H:i',
            'jam_pulang' => 'required|date_format:H:i',
            'jam_batas_pulang' => 'required|date_format:H:i|after:jam_pulang',
            'jam_evaluasi' => 'required|date_format:H:i',
            'toleransi_terlambat_menit' => 'required|numeric|min:0',
        ]);

        $this->jamRepo->updatePengaturan($request->all());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Pengaturan jam operasional & jadwal evaluasi berhasil diperbarui.',
        ]);

        return back()->with('success', 'Pengaturan jam operasional berhasil diperbarui.');
    }
}