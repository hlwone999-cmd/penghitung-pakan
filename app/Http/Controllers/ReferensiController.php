<?php

namespace App\Http\Controllers;

use App\Models\Referensi;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReferensiController extends Controller
{
    public function index(Request $request)
    {
        $referensi = Referensi::withCount('bahan')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('judul', 'like', '%'.$request->string('q').'%')->orWhere('kode', 'like', '%'.$request->string('q').'%')->orWhere('penulis', 'like', '%'.$request->string('q').'%')))
            ->orderBy('kode')->get();

        return view('referensi.index', ['referensi' => $referensi]);
    }

    public function create()
    {
        return view('referensi.form', ['referensi' => new Referensi(['jenis' => 'buku'])]);
    }

    public function store(Request $request)
    {
        Referensi::create($this->validated($request));

        return redirect()->route('referensi.index')->with('success', 'Referensi ditambahkan.');
    }

    public function edit(Referensi $referensi)
    {
        return view('referensi.form', ['referensi' => $referensi]);
    }

    public function update(Request $request, Referensi $referensi)
    {
        $referensi->update($this->validated($request, $referensi));

        return redirect()->route('referensi.index')->with('success', 'Referensi diperbarui.');
    }

    public function destroy(Referensi $referensi)
    {
        $referensi->delete();

        return redirect()->route('referensi.index')->with('success', 'Referensi dihapus.');
    }

    private function validated(Request $request, ?Referensi $ref = null): array
    {
        $v = $request->validate([
            'kode' => ['required', 'string', 'max:40', Rule::unique('referensi', 'kode')->ignore($ref?->id)],
            'judul' => ['required', 'string', 'max:255'],
            'penulis' => ['nullable', 'string', 'max:255'],
            'penerbit' => ['nullable', 'string', 'max:255'],
            'tahun' => ['nullable', 'integer', 'min:1800', 'max:'.(date('Y') + 1)],
            'jenis' => ['required', Rule::in(array_keys(Referensi::JENIS))],
            'doi' => ['nullable', 'string', 'max:255'],
            'url' => ['nullable', 'url', 'max:255'],
            'catatan' => ['nullable', 'string', 'max:5000'],
        ]);
        if ($request->user()->can('verifikasi data')) {
            $v['terverifikasi'] = $request->boolean('terverifikasi');
        }

        return $v;
    }
}
