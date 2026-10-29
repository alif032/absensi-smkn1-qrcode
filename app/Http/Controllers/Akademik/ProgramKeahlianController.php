<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Controller;
use App\Models\Pegawai;
use App\Models\ProgramKeahlian;
use App\Models\BidangKeahlian;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Validation\Rule;
use Spatie\Permission\PermissionRegistrar;

class ProgramKeahlianController extends Controller
{
    public function index()
    {
        return Inertia::render('Akademik/Program/Index', [
            'programList' => ProgramKeahlian::with(['bidangKeahlian', 'kaprog:id,kode_pegawai,nama'])->latest()->paginate(15),
            'bidangList' => BidangKeahlian::all(),
            'pegawaiList' => Pegawai::select('id', 'kode_pegawai', 'nama')->orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'bidang_keahlian_id' => ['required', 'exists:bidang_keahlians,id'],
            'kode' => ['required', 'string', 'max:10', Rule::unique(ProgramKeahlian::class, 'kode')],
            'nama' => ['required', 'string', 'max:255'],
            'kaprog_id' => ['nullable', 'exists:pegawais,id'],
        ]);

        $program = ProgramKeahlian::create($validated);

        if (! empty($validated['kaprog_id'])) {
            Pegawai::find($validated['kaprog_id'])?->syncAccountAndRoles();
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }

        return back()->with('success', 'Program Keahlian berhasil ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $program = ProgramKeahlian::findOrFail($id);
        $oldKaprogId = $program->kaprog_id;

        $validated = $request->validate([
            'bidang_keahlian_id' => ['required', 'exists:bidang_keahlians,id'],
            'kode' => ['required', 'string', 'max:10', Rule::unique(ProgramKeahlian::class, 'kode')->ignore($id)],
            'nama' => ['required', 'string', 'max:255'],
            'kaprog_id' => ['nullable', 'exists:pegawais,id'],
        ]);

        $program->update($validated);

        if ($oldKaprogId && $oldKaprogId !== ($validated['kaprog_id'] ?? null)) {
            Pegawai::find($oldKaprogId)?->syncAccountAndRoles();
        }
        if (! empty($validated['kaprog_id'])) {
            Pegawai::find($validated['kaprog_id'])?->syncAccountAndRoles();
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return back()->with('success', 'Program Keahlian berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        ProgramKeahlian::findOrFail($id)->delete();

        return back()->with('success', 'Program Keahlian berhasil dihapus.');
    }
}