<?php

namespace App\Http\Controllers;

use App\Models\HariLibur;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;

class HariLiburController extends Controller
{
    public function index(Request $request)
    {
        $tahunFilter = $request->input('tahun', (string) Carbon::now()->year);
        $kategoriFilter = $request->input('kategori', '');
        $search = $request->input('search', '');

        $query = HariLibur::query()
            ->when($tahunFilter && $tahunFilter !== 'semua', function ($q) use ($tahunFilter) {
                $q->where(function ($sub) use ($tahunFilter) {
                    $sub->whereYear('tanggal_mulai', $tahunFilter)
                        ->orWhereYear('tanggal_selesai', $tahunFilter);
                });
            })
            ->when($kategoriFilter !== '', function ($q) use ($kategoriFilter) {
                $q->where('kategori', $kategoriFilter);
            })
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nama', 'like', "%{$search}%")
                        ->orWhere('keterangan', 'like', "%{$search}%");
                });
            })
            ->orderBy('tanggal_mulai', 'asc');

        return Inertia::render('HariLibur/Index', [
            'hariLiburList' => $query->paginate(12)->withQueryString(),
            'statusHariIni' => HariLibur::cekHariLibur(Carbon::today()),
            'filters'       => [
                'tahun'    => $tahunFilter,
                'kategori' => $kategoriFilter,
                'search'   => $search,
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama'            => 'required|string|max:255',
            'kategori'        => 'required|in:nasional,sekolah,cuti_bersama',
            'tanggal_mulai'   => 'required|date',
            'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal_mulai',
            'keterangan'      => 'nullable|string|max:500',
        ], [
            'nama.required'                  => 'Nama hari libur wajib diisi.',
            'tanggal_mulai.required'         => 'Tanggal mulai libur wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
        ]);

        // Jika tanggal_selesai dikosongkan (libur 1 hari), otomatis samakan dengan tanggal_mulai
        if (empty($validated['tanggal_selesai'])) {
            $validated['tanggal_selesai'] = $validated['tanggal_mulai'];
        }

        HariLibur::create($validated);

        return back()->with('success', 'Jadwal hari libur berhasil ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $hariLibur = HariLibur::findOrFail($id);

        $validated = $request->validate([
            'nama'            => 'required|string|max:255',
            'kategori'        => 'required|in:nasional,sekolah,cuti_bersama',
            'tanggal_mulai'   => 'required|date',
            'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal_mulai',
            'keterangan'      => 'nullable|string|max:500',
        ], [
            'nama.required'                  => 'Nama hari libur wajib diisi.',
            'tanggal_mulai.required'         => 'Tanggal mulai libur wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
        ]);

        if (empty($validated['tanggal_selesai'])) {
            $validated['tanggal_selesai'] = $validated['tanggal_mulai'];
        }

        $hariLibur->update($validated);

        return back()->with('success', 'Jadwal hari libur berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $hariLibur = HariLibur::findOrFail($id);
        $hariLibur->delete();

        return back()->with('success', 'Jadwal hari libur berhasil dihapus.');
    }
}