<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\ScannerDevice;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

class ScannerDeviceController extends Controller
{
    // 1. Form pendaftaran perangkat untuk pos satpam
    public function showRegisterForm(Request $request)
    {
        $token = $request->cookie('scanner_device_token');
        $device = $token ? ScannerDevice::where('token', $token)->first() : null;

        if ($device && $device->status === 'approved') {
            return redirect()->route('pemindai.masuk');
        }

        return Inertia::render('Pemindai/RegisterDevice', [
            'device' => $device,
        ]);
    }

    // 2. Simpan pendaftaran perangkat baru (status: pending)
    public function storeRegister(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'registration_code' => 'required|string',
        ]);

        // Cek apakah kode rahasia yang dimasukkan cocok dengan .env
        if ($request->registration_code !== env('SCANNER_REGISTRATION_CODE', 'KODE_DEFAULT_RAHASIA')) {
            return back()->withErrors([
                'registration_code' => 'Kode akses pendaftaran perangkat salah atau tidak valid!'
            ]);
        }

        $token = Str::random(64);

        ScannerDevice::create([
            'name' => $request->name,
            'token' => $token,
            'status' => 'pending',
        ]);

        $cookie = cookie()->forever('scanner_device_token', $token);

        return redirect()->route('scanner.device.pending')->withCookie($cookie);
    }

    // 3. Halaman status menunggu persetujuan (pending)
    public function pendingNotice(Request $request)
    {
        $token = $request->cookie('scanner_device_token');
        $device = $token ? ScannerDevice::where('token', $token)->first() : null;

        if (!$device) {
            return redirect()->route('scanner.device.register');
        }

        if ($device->status === 'approved') {
            return redirect()->route('pemindai.masuk');
        }

        return Inertia::render('Pemindai/DevicePending', [
            'device' => $device,
        ]);
    }

    // --- PANEL ADMIN ---

    // 4. Daftar perangkat di dashboard Admin
    public function adminIndex()
    {
        return Inertia::render('Pemindai/AdminDevices', [
            'devices' => ScannerDevice::latest()->paginate(10)->withQueryString(),
        ]);
    }

    // 5. Admin menyetujui perangkat
    public function approve($id)
    {
        $device = ScannerDevice::findOrFail($id);
        $device->update(['status' => 'approved']);

        return back()->with('success', 'Perangkat berhasil disetujui.');
    }

    // 5b. Admin menolak perangkat
    public function reject($id)
    {
        $device = ScannerDevice::findOrFail($id);
        $device->update(['status' => 'rejected']);

        return back()->with('success', 'Perangkat berhasil ditolak.');
    }

    // 6. Admin menolak / menghapus perangkat
    public function destroy($id)
    {
        ScannerDevice::findOrFail($id)->delete();
        return back()->with('success', 'Perangkat berhasil dihapus.');
    }
}