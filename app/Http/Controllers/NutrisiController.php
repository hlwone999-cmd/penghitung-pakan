<?php

namespace App\Http\Controllers;

use App\Models\Nutrisi;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NutrisiController extends Controller
{
    public function index()
    {
        return view('nutrisi.index', ['nutrisi' => Nutrisi::urut()->get()]);
    }

    public function store(Request $request)
    {
        Nutrisi::create($this->validated($request));

        return back()->with('success', 'Atribut nutrisi ditambahkan.');
    }

    public function update(Request $request, Nutrisi $nutrisi)
    {
        $data = $this->validated($request, $nutrisi);
        if ($nutrisi->kode === Nutrisi::BK) {
            $data['kode'] = Nutrisi::BK; // BK adalah dasar konversi, kodenya dikunci.
        }
        $nutrisi->update($data);

        return back()->with('success', 'Atribut nutrisi diperbarui.');
    }

    public function destroy(Nutrisi $nutrisi)
    {
        abort_if($nutrisi->kode === Nutrisi::BK, 422, 'BK tidak dapat dihapus.');
        $nutrisi->delete();

        return back()->with('success', 'Atribut nutrisi dihapus.');
    }

    private function validated(Request $request, ?Nutrisi $n = null): array
    {
        return $request->validate([
            'kode' => ['required', 'alpha_dash', 'max:20', Rule::unique('nutrisi', 'kode')->ignore($n?->id)],
            'nama' => ['required', 'string', 'max:255'],
            'satuan' => ['required', 'string', 'max:20'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
        ]) + ['urutan' => 0];
    }
}
