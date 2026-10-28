<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Controller;
use App\Models\BidangKeahlian;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Validation\Rule;

class BidangKeahlianController extends Controller
{
    public function index()
    {
        return Inertia::render('Akademik/Bidang/Index', [
            'bidangList' => BidangKeahlian::latest()->paginate(10),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255', Rule::unique(BidangKeahlian::class, 'nama')],
        ]);

        BidangKeahlian::create($validated);

        return back()->with('success', 'Bidang Keahlian berhasil ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $bidang = BidangKeahlian::findOrFail($id);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255', Rule::unique(BidangKeahlian::class, 'nama')->ignore($id)],
        ]);

        $bidang->update($validated);

        return back()->with('success', 'Bidang Keahlian berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        BidangKeahlian::findOrFail($id)->delete();

        return back()->with('success', 'Bidang Keahlian berhasil dihapus.');
    }
}