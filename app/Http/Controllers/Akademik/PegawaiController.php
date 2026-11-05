<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\KonsentrasiKeahlian;
use App\Models\Pegawai;
use App\Models\ProgramKeahlian;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Spatie\Permission\PermissionRegistrar;

class PegawaiController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $jabatan = $request->input('jabatan', '');

        $pegawaiList = Pegawai::with([
            'user:id,name,email',
            'programDipimpin:id,kode,nama,kaprog_id',
            'konsentrasiDipimpin:id,kode,nama,ketua_id',
            'kelasBinaan:id,tingkat,nama,wali_kelas_id',
        ])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nama', 'like', "%{$search}%")
                        ->orWhere('kode_pegawai', 'like', "%{$search}%")
                        ->orWhere('tipe_pegawai', 'like', "%{$search}%");
                });
            })
            ->when($jabatan === 'kaprog', fn ($q) => $q->whereHas('programDipimpin'))
            ->when($jabatan === 'ketua_konsentrasi', fn ($q) => $q->whereHas('konsentrasiDipimpin'))
            ->when($jabatan === 'wali_kelas', fn ($q) => $q->whereHas('kelasBinaan'))
            ->orderBy('nama')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Akademik/Pegawai/Index', [
            'pegawaiList' => $pegawaiList,
            'allPegawais' => Pegawai::select('id', 'kode_pegawai', 'nama', 'tipe_pegawai')->orderBy('nama')->get(),
            'programList' => ProgramKeahlian::with('kaprog:id,kode_pegawai,nama')->orderBy('kode')->get(),
            'konsentrasiList' => KonsentrasiKeahlian::with(['programKeahlian:id,kode,nama', 'ketua:id,kode_pegawai,nama'])->orderBy('kode')->get(),
            'kelasList' => Kelas::with(['konsentrasiKeahlian.programKeahlian', 'waliKelas:id,kode_pegawai,nama'])
                ->orderByRaw("CASE tingkat WHEN 'X' THEN 1 WHEN 'XI' THEN 2 WHEN 'XII' THEN 3 ELSE 4 END")
                ->orderBy('nama')
                ->get(),
            'filters' => [
                'search' => $search,
                'jabatan' => $jabatan,
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode_pegawai'   => ['required', 'string', 'max:30', Rule::unique(Pegawai::class, 'kode_pegawai')],
            'nama'           => ['required', 'string', 'max:255'],
            'status_pegawai' => ['nullable', 'string', 'max:50'],
            'tipe_pegawai'   => ['nullable', 'string', 'max:50'],
        ]);

        Pegawai::create($validated);

        return back()->with('success', 'Data pegawai berhasil ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $pegawai = Pegawai::findOrFail($id);

        $validated = $request->validate([
            'kode_pegawai'   => ['required', 'string', 'max:30', Rule::unique(Pegawai::class, 'kode_pegawai')->ignore($id)],
            'nama'           => ['required', 'string', 'max:255'],
            'status_pegawai' => ['nullable', 'string', 'max:50'],
            'tipe_pegawai'   => ['nullable', 'string', 'max:50'],
        ]);

        $pegawai->update($validated);
        $pegawai->syncAccountAndRoles();

        return back()->with('success', 'Data pegawai berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        Pegawai::findOrFail($id)->delete();

        return back()->with('success', 'Data pegawai berhasil dihapus.');
    }

    /**
     * Endpoint terpusat untuk menugaskan/mencabut jabatan:
     * - jenis = 'kaprog' -> target_id = program_keahlian.id
     * - jenis = 'ketua_konsentrasi' -> target_id = konsentrasi_keahlian.id
     * - jenis = 'wali_kelas' -> target_id = kelas.id
     */
    public function assignJabatan(Request $request)
    {
        $validated = $request->validate([
            'jenis'      => ['required', Rule::in(['kaprog', 'ketua_konsentrasi', 'wali_kelas'])],
            'target_id'  => ['required', 'integer'],
            'pegawai_id' => ['nullable', 'integer', 'exists:pegawais,id'],
        ]);

        DB::transaction(function () use ($validated) {
            $oldPegawaiId = null;
            $newPegawaiId = $validated['pegawai_id'] ?? null;

            if ($validated['jenis'] === 'kaprog') {
                $program = ProgramKeahlian::findOrFail($validated['target_id']);
                $oldPegawaiId = $program->kaprog_id;
                $program->update(['kaprog_id' => $newPegawaiId]);
            } elseif ($validated['jenis'] === 'ketua_konsentrasi') {
                $konsentrasi = KonsentrasiKeahlian::findOrFail($validated['target_id']);
                $oldPegawaiId = $konsentrasi->ketua_id;
                $konsentrasi->update(['ketua_id' => $newPegawaiId]);
            } elseif ($validated['jenis'] === 'wali_kelas') {
                $kelas = Kelas::findOrFail($validated['target_id']);
                $oldPegawaiId = $kelas->wali_kelas_id;
                $kelas->update(['wali_kelas_id' => $newPegawaiId]);

                // Sinkronkan snapshot nama Wali Kelas hanya pada riwayat Tahun Ajaran yang sedang aktif berjalan
                $tahunAktif = \App\Models\TahunAjaran::where('is_active', true)->first();
                if ($tahunAktif) {
                    $namaWaliBaru = $newPegawaiId
                        ? Pegawai::where('id', $newPegawaiId)->value('nama')
                        : null;

                    \App\Models\RiwayatKelasSiswa::where('kelas_id', $kelas->id)
                        ->where('tahun_ajaran_id', $tahunAktif->id)
                        ->update([
                            'wali_kelas_id'            => $newPegawaiId,
                            'nama_wali_kelas_snapshot' => $namaWaliBaru,
                        ]);
                }
            }

            if ($oldPegawaiId && $oldPegawaiId !== $newPegawaiId) {
                Pegawai::find($oldPegawaiId)?->syncAccountAndRoles();
            }

            if ($newPegawaiId) {
                Pegawai::find($newPegawaiId)?->syncAccountAndRoles();
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return back()->with('success', 'Penugasan jabatan dan hak akses akun (Role) berhasil disinkronkan.');
    }
}