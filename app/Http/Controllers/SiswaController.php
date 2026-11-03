<?php

namespace App\Http\Controllers;

use App\Exports\SiswaExport;
use App\Http\Controllers\Controller;
use App\Models\KonsentrasiKeahlian;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Repositories\Contracts\SiswaRepositoryInterface;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class SiswaController extends Controller
{
    public function __construct(
        protected SiswaRepositoryInterface $siswaRepo
    ) {
    }

    public function index(Request $request)
    {
        $filters = [
            'search'   => $request->input('search', ''),
            'kelas_id' => $request->input('kelas_id', ''),
            'status'   => $request->input('status', 'aktif'),
        ];

        return Inertia::render('Siswa/Index', [
            'siswaList' => $this->siswaRepo->getPaginated($filters),
            'filters' => $filters,
            'kelases' => Kelas::select('id', 'nama', 'tingkat')
                ->orderByRaw("CASE tingkat WHEN 'X' THEN 1 WHEN 'XI' THEN 2 WHEN 'XII' THEN 3 ELSE 4 END")
                ->orderBy('nama')
                ->get(),
            'konsentrasiKeahlians' => KonsentrasiKeahlian::select('id', 'nama', 'kode')->get(),
        ]);
    }

    public function listData(Request $request)
    {
        $filters = $request->only(['search', 'kelas_id', 'konsentrasi_keahlian_id', 'per_page', 'status']);
        $data = $this->siswaRepo->getPaginated($filters);

        return response()->json($data);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nisn' => 'required|string|max:10|unique:siswas,nisn',
            'nis' => 'nullable|string|max:10|unique:siswas,nis',
            'nama' => 'required|string|max:255',
            'kelas_id' => 'required|exists:kelas,id',
            'jenis_kelamin' => 'required|in:L,P',
            'tempat_lahir' => 'required|string|max:100',
            'tanggal_lahir' => 'required|date',
            'agama' => 'required|string|max:20',
            'no_hp_ortu' => 'nullable|string|max:20',
            'status' => 'required|in:aktif,mengundurkan diri,pindah,keluar,lulus,pkl',
        ]);

        $this->validateAcademicStatusRules((int) $validated['kelas_id'], $validated['status']);

        $siswa = $this->siswaRepo->create($validated);
        $this->syncGraduationHistoryIfLulus($siswa->id, (int) $validated['kelas_id'], $validated['status']);

        return redirect()->back()->with('success', 'Data siswa berhasil ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $validated = $request->validate([
            'nisn' => 'required|string|max:10|unique:siswas,nisn,' . $id,
            'nis' => 'nullable|string|max:10|unique:siswas,nis,' . $id,
            'nama' => 'required|string|max:255',
            'kelas_id' => 'required|exists:kelas,id',
            'jenis_kelamin' => 'required|in:L,P',
            'tempat_lahir' => 'required|string|max:100',
            'tanggal_lahir' => 'required|date',
            'agama' => 'required|string|max:20',
            'no_hp_ortu' => 'nullable|string|max:20',
            'status' => 'required|in:aktif,mengundurkan diri,pindah,keluar,lulus,pkl',
        ]);

        $this->validateAcademicStatusRules((int) $validated['kelas_id'], $validated['status']);

        // Jika status diubah menjadi selain 'pkl', bersihkan atribut penempatan PKL agar tidak memicu data ghosting
        if ($validated['status'] !== 'pkl') {
            $validated['tempat_pkl'] = null;
            $validated['tanggal_mulai_pkl'] = null;
            $validated['tanggal_selesai_pkl'] = null;
        }

        $this->siswaRepo->update($id, $validated);
        $this->syncGraduationHistoryIfLulus($id, (int) $validated['kelas_id'], $validated['status']);

        return redirect()->back()->with('success', 'Data siswa berhasil diperbarui.');
    }

    /**
     * Validasi aturan bisnis akademik:
     * - Status 'lulus' HANYA boleh untuk siswa Kelas XII.
     * - Status 'pkl' HANYA boleh untuk siswa Kelas XI atau XII (Kelas X dilarang).
     */
    private function validateAcademicStatusRules(int $kelasId, string $status): void
    {
        $kelas = Kelas::findOrFail($kelasId);
        $tingkat = strtoupper(trim($kelas->tingkat));

        if ($status === 'lulus' && !in_array($tingkat, ['XII', '12'], true)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'status' => "Pelanggaran Aturan Akademik: Siswa di Tingkat {$kelas->tingkat} ({$kelas->nama}) tidak dapat diubah menjadi 'Lulus'. Hanya siswa Tingkat XII yang berhak diluluskan.",
            ]);
        }

        if ($status === 'pkl' && !in_array($tingkat, ['XI', '11', 'XII', '12'], true)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'status' => "Pelanggaran Aturan Akademik: Siswa Tingkat {$kelas->tingkat} ({$kelas->nama}) belum diperbolehkan mengikuti PKL. Program PKL hanya berlaku untuk Tingkat XI dan XII.",
            ]);
        }
    }

    /**
     * Jika status siswa Kelas XII diubah menjadi 'lulus' lewat form Siswa,
     * pastikan tercatat di riwayat_kelas_siswas pada Tahun Ajaran aktif.
     */
    private function syncGraduationHistoryIfLulus(int $siswaId, int $kelasId, string $status): void
    {
        if ($status !== 'lulus') {
            return;
        }

        $tahunAktif = \App\Models\TahunAjaran::where('is_active', true)->first()
            ?? \App\Models\TahunAjaran::orderBy('id', 'desc')->first();

        if ($tahunAktif) {
            \App\Models\RiwayatKelasSiswa::updateOrCreate(
                [
                    'siswas_id'       => $siswaId,
                    'tahun_ajaran_id' => $tahunAktif->id,
                ],
                [
                    'kelas_id'            => $kelasId,
                    'status_pembelajaran' => 'lulus',
                ]
            );
        }
    }

    /**
     * Inline Quick-Edit khusus untuk melengkapi/mengubah Nomor HP Orang Tua/Wali tanpa membuka modal penuh.
     */
    public function updateKontakOrtu(Request $request, int $id)
    {
        $validated = $request->validate([
            'no_hp_ortu' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]*$/'],
        ], [
            'no_hp_ortu.regex' => 'Nomor HP hanya boleh berisi angka, spasi, atau tanda +.',
        ]);

        $cleanPhone = isset($validated['no_hp_ortu'])
            ? preg_replace('/[^0-9+]/', '', trim($validated['no_hp_ortu']))
            : null;

        $siswa = \App\Models\Siswa::findOrFail($id);
        $siswa->update([
            'no_hp_ortu' => $cleanPhone !== '' ? $cleanPhone : null,
        ]);

        return redirect()->back()->with('success', "Nomor HP Orang Tua untuk {$siswa->nama} berhasil disimpan.");
    }

    public function destroy(int $id)
    {
        $this->siswaRepo->delete($id);

        return back()->with('success', 'Data siswa berhasil dihapus.');
    }

    public function exportExcel(Request $request)
    {
        $filters = $request->only(['search', 'kelas_id']);
        $fileName = 'data-siswa-' . date('Y-m-d') . '.xlsx';

        return Excel::download(new SiswaExport($filters), $fileName);
    }
}