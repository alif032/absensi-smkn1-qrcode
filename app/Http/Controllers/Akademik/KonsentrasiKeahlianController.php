<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Controller;
use App\Models\KonsentrasiKeahlian;
use App\Models\Pegawai;
use App\Models\ProgramKeahlian;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Validation\Rule;
use Spatie\Permission\PermissionRegistrar;

class KonsentrasiKeahlianController extends Controller
{
    public function index()
    {
        return Inertia::render('Akademik/Konsentrasi/Index', [
            'konsentrasiList' => KonsentrasiKeahlian::with(['programKeahlian.bidangKeahlian', 'ketua:id,kode_pegawai,nama'])->latest()->paginate(15),
            'programList' => ProgramKeahlian::with('bidangKeahlian')->get(),
            'pegawaiList' => Pegawai::select('id', 'kode_pegawai', 'nama')->orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'program_keahlian_id' => ['required', 'exists:program_keahlians,id'],
            'kode' => ['required', 'string', 'max:15', Rule::unique(KonsentrasiKeahlian::class, 'kode')],
            'nama' => ['required', 'string', 'max:255'],
            'ketua_id' => ['nullable', 'exists:pegawais,id'],
        ]);

        KonsentrasiKeahlian::create($validated);

        if (! empty($validated['ketua_id'])) {
            Pegawai::find($validated['ketua_id'])?->syncAccountAndRoles();
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }

        return back()->with('success', 'Konsentrasi Keahlian berhasil ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $konsentrasi = KonsentrasiKeahlian::findOrFail($id);
        $oldKetuaId = $konsentrasi->ketua_id;

        $validated = $request->validate([
            'program_keahlian_id' => ['required', 'exists:program_keahlians,id'],
            'kode' => ['required', 'string', 'max:15', Rule::unique(KonsentrasiKeahlian::class, 'kode')->ignore($id)],
            'nama' => ['required', 'string', 'max:255'],
            'ketua_id' => ['nullable', 'exists:pegawais,id'],
        ]);

        $konsentrasi->update($validated);

        if ($oldKetuaId && $oldKetuaId !== ($validated['ketua_id'] ?? null)) {
            Pegawai::find($oldKetuaId)?->syncAccountAndRoles();
        }
        if (! empty($validated['ketua_id'])) {
            Pegawai::find($validated['ketua_id'])?->syncAccountAndRoles();
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return back()->with('success', 'Konsentrasi Keahlian berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        KonsentrasiKeahlian::findOrFail($id)->delete();

        return back()->with('success', 'Konsentrasi Keahlian berhasil dihapus.');
    }
}