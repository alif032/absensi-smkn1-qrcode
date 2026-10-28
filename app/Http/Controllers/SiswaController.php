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
        return Inertia::render('Siswa/Index', [
            'siswaList' => $this->siswaRepo->getPaginated($request->all()),
            'filters' => $request->only(['search', 'kelas_id']),
            'kelases' => Kelas::select('id', 'nama', 'tingkat')->get(),
            'konsentrasiKeahlians' => KonsentrasiKeahlian::select('id', 'nama', 'kode')->get(),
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
            'nisn' => ['required', 'string', 'between:8,10', Rule::unique(Siswa::class, 'nisn')],
            'nis' => ['nullable', 'string', 'max:20', Rule::unique(Siswa::class, 'nis')],
            'nama' => ['required', 'string', 'max:255'],
            'kelas_id' => ['required', 'exists:kelas,id'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tempat_lahir' => ['required', 'string', 'max:100'],
            'tanggal_lahir' => ['required', 'date'],
            'agama' => ['required', 'string', 'max:20'],
            'no_hp_ortu' => ['nullable', 'string', 'max:20'],
            'status' => ['required', Rule::in(['aktif', 'mengundurkan diri', 'pindah', 'keluar'])],
        ]);

        $this->siswaRepo->create($validated);

        return back()->with('success', 'Data siswa berhasil ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $validated = $request->validate([
            'nisn' => ['required', 'string', 'between:8,10', Rule::unique(Siswa::class, 'nisn')->ignore($id)],
            'nis' => ['nullable', 'string', 'max:20', Rule::unique(Siswa::class, 'nis')->ignore($id)],
            'nama' => ['required', 'string', 'max:255'],
            'kelas_id' => ['required', 'exists:kelas,id'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tempat_lahir' => ['required', 'string', 'max:100'],
            'tanggal_lahir' => ['required', 'date'],
            'agama' => ['required', 'string', 'max:20'],
            'no_hp_ortu' => ['nullable', 'string', 'max:20'],
            'status' => ['required', Rule::in(['aktif', 'mengundurkan diri', 'pindah', 'keluar'])],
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
        $filters = $request->only(['search', 'kelas_id']);
        $fileName = 'data-siswa-' . date('Y-m-d') . '.xlsx';

        return Excel::download(new SiswaExport($filters), $fileName);
    }
}