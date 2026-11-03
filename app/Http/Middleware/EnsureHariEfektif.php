<?php

namespace App\Http\Middleware;

use App\Models\HariLibur;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureHariEfektif
{
    /**
     * Cegah eksekusi evaluasi ketidakhadiran / presensi pada hari libur atau akhir pekan.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $tanggalTarget = $request->input('tanggal')
            ? Carbon::parse($request->input('tanggal'))
            : Carbon::today();

        $infoLibur = HariLibur::cekHariLibur($tanggalTarget);

        if ($infoLibur !== null) {
            $pesan = "Proses dibatalkan: Tanggal " . $tanggalTarget->translatedFormat('d F Y') . " adalah {$infoLibur['label']}. Sistem presensi dan evaluasi Alpa otomatis dinonaktifkan pada hari libur.";

            if ($request->expectsJson() && ! $request->header('X-Inertia')) {
                return response()->json([
                    'success' => false,
                    'message' => $pesan,
                ], 422);
            }

            return redirect()->back()->with('error', $pesan);
        }

        return $next($request);
    }
}