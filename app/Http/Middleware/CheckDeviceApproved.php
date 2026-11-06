<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\ScannerDevice;
use Symfony\Component\HttpFoundation\Response;

class CheckDeviceApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        // Ambil token dari cookie browser
        $token = $request->cookie('scanner_device_token');

        if (!$token) {
            return redirect()->route('scanner.device.register');
        }

        // Cek ke database apakah perangkat terdaftar dan statusnya 'approved'
        $device = ScannerDevice::where('token', $token)->where('status', 'approved')->first();

        if (!$device) {
            // Jika belum disetujui atau ditolak, arahkan ke halaman informasi pending/ditolak
            return redirect()->route('scanner.device.pending');
        }

        return $next($request);
    }
}
