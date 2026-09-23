<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Jurusan;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Validation\Rule;

class KelasJurusanController extends Controller
{
    public function index()
    {
        return Inertia::render('KelasJurusan/Index', [
            'kelasList' => Kelas::with('jurusan')->get(),
            'jurusanList' => Jurusan::all(),
        ]);
    }

    public function saveJurusan(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'kode' => [
                'required',
                'string',
                'max:10',
                Rule::unique(Jurusan::class, 'kode'),
            ],
        ]);

        Jurusan::create($validated);

        return back()->with('success', 'Jurusan berhasil ditambahkan.');
    }

    public function saveKelas(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'tingkat' => 'required|string|max:5',
            'jurusan_id' => 'required|exists:jurusans,id', // Sesuai dengan nama tabel 'jurusans'
        ]);

        Kelas::create($validated);

        return back()->with('success', 'Kelas berhasil ditambahkan.');
    }

    public function deleteKelas(int $id)
    {
        Kelas::findOrFail($id)->delete();

        return back()->with('success', 'Kelas berhasil dihapus.');
    }
}
