<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\KonsentrasiKeahlian;
use App\Models\Pegawai;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Validation\Rule;
use Spatie\Permission\PermissionRegistrar;

class KelasController extends Controller
{
    public function index(Request $request)
    {
        return Inertia::render('Akademik/Kelas/Index', [
            'kelasList' => Kelas::with(['konsentrasiKeahlian.programKeahlian', 'waliKelas:id,kode_pegawai,nama'])
                ->when($request->tingkat, fn ($q, $t) => $q->where('tingkat', $t))
                ->when($request->search, function ($query, $search) {
                    $s = trim($search);
                    $query->where(function ($q) use ($s) {
                        $q->where('nama', 'like', "%{$s}%")
                          ->orWhere('tingkat', 'like', "%{$s}%")
                          ->orWhereHas('waliKelas', fn ($wq) => $wq->where('nama', 'like', "%{$s}%"))
                          ->orWhereHas('konsentrasiKeahlian', function ($kQuery) use ($s) {
                              $kQuery->where('nama', 'like', "%{$s}%")
                                     ->orWhere('kode', 'like', "%{$s}%")
                                     ->orWhereHas('programKeahlian', function ($pQuery) use ($s) {
                                         $pQuery->where('nama', 'like', "%{$s}%")
                                                ->orWhere('kode', 'like', "%{$s}%");
                                     });
                          });
                    });
                })
                ->orderByRaw("CASE tingkat WHEN 'X' THEN 1 WHEN 'XI' THEN 2 WHEN 'XII' THEN 3 ELSE 4 END")
                ->orderBy('nama')
                ->paginate(25)
                ->withQueryString(),
            'konsentrasiList' => KonsentrasiKeahlian::with('programKeahlian')->get(),
            'pegawaiList' => Pegawai::select('id', 'kode_pegawai', 'nama')->orderBy('nama')->get(),
            'filters' => $request->only(['tingkat', 'search']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'konsentrasi_keahlian_id' => ['required', 'exists:konsentrasi_keahlians,id'],
            'tingkat' => ['required', Rule::in(['X', 'XI', 'XII', '10', '11', '12'])],
            'nama' => ['required', 'string', 'max:255'],
            'wali_kelas_id' => ['nullable', 'exists:pegawais,id'],
        ]);

        Kelas::create($validated);

        if (! empty($validated['wali_kelas_id'])) {
            Pegawai::find($validated['wali_kelas_id'])?->syncAccountAndRoles();
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }

        return back()->with('success', 'Kelas / Rombel berhasil ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $kelas = Kelas::findOrFail($id);
        $oldWaliId = $kelas->wali_kelas_id;

        $validated = $request->validate([
            'konsentrasi_keahlian_id' => ['required', 'exists:konsentrasi_keahlians,id'],
            'tingkat' => ['required', Rule::in(['X', 'XI', 'XII', '10', '11', '12'])],
            'nama' => ['required', 'string', 'max:255'],
            'wali_kelas_id' => ['nullable', 'exists:pegawais,id'],
        ]);

        $kelas->update($validated);

        if ($oldWaliId && $oldWaliId !== ($validated['wali_kelas_id'] ?? null)) {
            Pegawai::find($oldWaliId)?->syncAccountAndRoles();
        }
        if (! empty($validated['wali_kelas_id'])) {
            Pegawai::find($validated['wali_kelas_id'])?->syncAccountAndRoles();
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return back()->with('success', 'Kelas / Rombel berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        Kelas::findOrFail($id)->delete();

        return back()->with('success', 'Kelas berhasil dihapus.');
    }
}