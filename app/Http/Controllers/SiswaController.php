<?php

namespace App\Http\Controllers;

use App\Exports\SiswaExport;
use App\Http\Controllers\Controller;
use App\Models\Jurusan;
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
        return Inertia::render('Siswa/Index', [
            'siswaList' => $this->siswaRepo->getPaginated($request->all()),
            'filters' => $request->only(['search', 'kelas_id', 'jurusan_id']),
            'kelases' => Kelas::select('id', 'nama', 'tingkat')->get(),
            'jurusans' => Jurusan::select('id', 'nama', 'kode')->get(),
        ]);
    }

    public function listData(Request $request)
    {
        return response()->json(
            $this->siswaRepo->getPaginated($request->all())
        );
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nisn' => ['required', 'string', 'size:10', Rule::unique(Siswa::class, 'nisn')],
            'nis' => ['nullable', 'string', 'max:20', Rule::unique(Siswa::class, 'nis')],
            'nama' => ['required', 'string', 'max:255'],
            'kelas_id' => ['required', 'exists:kelas,id'],
            'jurusan_id' => ['required', 'exists:jurusans,id'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'no_hp_ortu' => ['nullable', 'string', 'max:20'],
            'status' => ['required', Rule::in(['aktif', 'lulus', 'pindah', 'do'])],
            'barcode_code' => ['nullable', 'string', Rule::unique(Siswa::class, 'barcode_code')],
        ]);

        if (empty($validated['barcode_code'])) {
            $validated['barcode_code'] = $validated['nisn'];
        }

        $this->siswaRepo->create($validated);

        return back()->with('success', 'Data siswa berhasil ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $validated = $request->validate([
            'nisn' => ['required', 'string', 'size:10', Rule::unique(Siswa::class, 'nisn')->ignore($id)],
            'nis' => ['nullable', 'string', 'max:20', Rule::unique(Siswa::class, 'nis')->ignore($id)],
            'nama' => ['required', 'string', 'max:255'],
            'kelas_id' => ['required', 'exists:kelas,id'],
            'jurusan_id' => ['required', 'exists:jurusans,id'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'no_hp_ortu' => ['nullable', 'string', 'max:20'],
            'status' => ['required', Rule::in(['aktif', 'lulus', 'pindah', 'do'])],
            'barcode_code' => ['nullable', 'string', Rule::unique(Siswa::class, 'barcode_code')->ignore($id)],
        ]);

        $this->siswaRepo->update($id, $validated);

        return back()->with('success', 'Data siswa berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $this->siswaRepo->delete($id);

        return back()->with('success', 'Data siswa berhasil dihapus.');
    }

    public function exportExcel(Request $request)
    {
        $filters = $request->only(['search', 'kelas_id', 'jurusan_id']);
        $fileName = 'data-siswa-' . date('Y-m-d') . '.xlsx';

        return Excel::download(new SiswaExport($filters), $fileName);
    }
}
