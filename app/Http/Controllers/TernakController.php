<?php

namespace App\Http\Controllers;

use App\Models\FaseProduksi;
use App\Models\KebutuhanNutrisi;
use App\Models\Nutrisi;
use App\Models\Referensi;
use App\Models\Ternak;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TernakController extends Controller
{
    public function index()
    {
        return view('ternak.index', [
            'ternak' => Ternak::with(['fase' => fn ($q) => $q->withCount('kebutuhan')])->orderBy('jenis_ternak')->orderBy('nama')->get(),
        ]);
    }

    public function show(Ternak $ternak)
    {
        $ternak->load(['fase.kebutuhan.nutrisi', 'fase.kebutuhan.referensi']);

        return view('ternak.show', ['ternak' => $ternak, 'nutrisi' => Nutrisi::urut()->get()]);
    }

    public function create()
    {
        return view('ternak.form', ['ternak' => new Ternak(['jenis_ternak' => 'ruminansia', 'basis_kebutuhan' => 'DM'])]);
    }

    public function store(Request $request)
    {
        $ternak = Ternak::create($this->validated($request));

        return redirect()->route('ternak.show', $ternak)->with('success', 'Jenis ternak ditambahkan. Lanjutkan dengan menambah fase produksi.');
    }

    public function edit(Ternak $ternak)
    {
        return view('ternak.form', ['ternak' => $ternak]);
    }

    public function update(Request $request, Ternak $ternak)
    {
        $ternak->update($this->validated($request, $ternak));

        return redirect()->route('ternak.show', $ternak)->with('success', 'Data ternak diperbarui.');
    }

    public function destroy(Ternak $ternak)
    {
        $ternak->delete();

        return redirect()->route('ternak.index')->with('success', 'Data ternak dihapus.');
    }

    public function storeFase(Request $request, Ternak $ternak)
    {
        $ternak->fase()->create($this->validatedFase($request));

        return back()->with('success', 'Fase produksi ditambahkan.');
    }

    public function updateFase(Request $request, FaseProduksi $fase)
    {
        $fase->update($this->validatedFase($request));

        return back()->with('success', 'Fase produksi diperbarui.');
    }

    public function destroyFase(FaseProduksi $fase)
    {
        $fase->delete();

        return back()->with('success', 'Fase produksi dihapus.');
    }

    public function editKebutuhan(FaseProduksi $fase)
    {
        $fase->load(['ternak', 'kebutuhan']);

        return view('ternak.kebutuhan', [
            'fase' => $fase,
            'nutrisi' => Nutrisi::urut()->get(),
            'referensi' => Referensi::orderBy('kode')->get(),
            'kebutuhan' => $fase->kebutuhan->keyBy('nutrisi_id'),
        ]);
    }

    public function updateKebutuhan(Request $request, FaseProduksi $fase)
    {
        $v = $request->validate([
            'kebutuhan' => ['array'],
            'kebutuhan.*.min' => ['nullable', 'numeric', 'min:0'],
            'kebutuhan.*.max' => ['nullable', 'numeric', 'min:0'],
            'kebutuhan.*.referensi_id' => ['nullable', 'exists:referensi,id'],
            'kebutuhan.*.terverifikasi' => ['nullable', 'boolean'],
        ]);
        $bisaVerifikasi = $request->user()->can('verifikasi data');
        $errors = [];
        $nutrisi = Nutrisi::pluck('kode', 'id');

        DB::transaction(function () use ($v, $fase, $bisaVerifikasi, &$errors, $nutrisi) {
            foreach ($nutrisi as $nid => $kode) {
                $row = $v['kebutuhan'][$nid] ?? [];
                $min = ($row['min'] ?? '') === '' ? null : (float) $row['min'];
                $max = ($row['max'] ?? '') === '' ? null : (float) $row['max'];
                $existing = KebutuhanNutrisi::where('fase_id', $fase->id)->where('nutrisi_id', $nid)->first();
                if ($min === null && $max === null) {
                    $existing?->delete();

                    continue;
                }
                if ($min !== null && $max !== null && $min > $max) {
                    $errors["kebutuhan.{$nid}.min"] = "{$kode}: nilai minimum tidak boleh melebihi maksimum.";

                    continue;
                }
                if (empty($row['referensi_id'])) {
                    // Mencegah generalisasi lintas spesies tanpa dasar: setiap kebutuhan wajib bersumber.
                    $errors["kebutuhan.{$nid}.referensi_id"] = "{$kode}: pilih referensi sumber kebutuhan.";

                    continue;
                }
                $attrs = [
                    'ternak_id' => $fase->ternak_id,
                    'min_nilai' => $min,
                    'max_nilai' => $max,
                    'referensi_id' => $row['referensi_id'],
                    'sumber' => Referensi::find($row['referensi_id'])?->kode,
                    'terverifikasi' => $bisaVerifikasi ? (bool) ($row['terverifikasi'] ?? false) : ($existing?->terverifikasi && $existing->min_nilai == $min && $existing->max_nilai == $max),
                ];
                $existing ? $existing->update($attrs) : KebutuhanNutrisi::create($attrs + ['fase_id' => $fase->id, 'nutrisi_id' => $nid]);
            }
            if ($errors) {
                throw ValidationException::withMessages($errors);
            }
        });

        return redirect()->route('ternak.show', $fase->ternak_id)->with('success', 'Kebutuhan nutrisi fase '.$fase->nama_fase.' diperbarui.');
    }

    private function validated(Request $request, ?Ternak $ternak = null): array
    {
        return $request->validate([
            'kode' => ['required', 'string', 'max:30', Rule::unique('ternak', 'kode')->ignore($ternak?->id)],
            'nama' => ['required', 'string', 'max:255'],
            'jenis_ternak' => ['required', Rule::in(array_keys(Ternak::JENIS))],
            'basis_kebutuhan' => ['required', Rule::in(['AF', 'DM'])],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
        ]);
    }

    private function validatedFase(Request $request): array
    {
        return $request->validate([
            'nama_fase' => ['required', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'konsumsi_bk_kg' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]) + ['urutan' => 0];
    }
}
