<?php

namespace App\Http\Controllers;

use App\Models\BahanPakan;
use App\Models\KategoriBahan;
use App\Models\KomposisiNutrisiBahan;
use App\Models\Nutrisi;
use App\Models\Referensi;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BahanPakanController extends Controller
{
    public function index(Request $request)
    {
        $bahan = BahanPakan::with(['kategori', 'referensi', 'komposisi.nutrisi'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->string('q').'%';
                $q->where(fn ($w) => $w->where('nama', 'like', $term)->orWhere('kode', 'like', $term)->orWhere('nama_latin', 'like', $term));
            })
            ->when($request->filled('kategori'), fn ($q) => $q->where('kategori_id', $request->integer('kategori')))
            ->when($request->filled('basis'), fn ($q) => $q->where('basis', $request->string('basis')))
            ->when($request->input('verifikasi') === 'belum', fn ($q) => $q->whereHas('komposisi', fn ($k) => $k->where('terverifikasi', false)))
            ->when($request->input('verifikasi') === 'sudah', fn ($q) => $q->whereDoesntHave('komposisi', fn ($k) => $k->where('terverifikasi', false)))
            ->orderBy('kode')
            ->paginate(25)->withQueryString();

        return view('bahan.index', [
            'bahan' => $bahan,
            'kategori' => KategoriBahan::orderBy('urutan')->get(),
            'nutrisi' => Nutrisi::urut()->get(),
        ]);
    }

    public function show(BahanPakan $bahan)
    {
        $bahan->load(['kategori', 'referensi', 'komposisi.nutrisi', 'komposisi.referensi']);

        return view('bahan.show', ['bahan' => $bahan, 'nutrisi' => Nutrisi::urut()->get()]);
    }

    public function create()
    {
        return view('bahan.form', $this->formData(new BahanPakan(['basis' => 'AF', 'batas_maks_default' => 100, 'aktif' => true])));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $bahan = DB::transaction(function () use ($data, $request) {
            $bahan = BahanPakan::create($data['bahan'] + ['created_by' => $request->user()->id]);
            $this->syncKomposisi($bahan, $data['nutrisi'], $request);

            return $bahan;
        });

        return redirect()->route('bahan.show', $bahan)->with('success', 'Bahan pakan berhasil ditambahkan.');
    }

    public function edit(BahanPakan $bahan)
    {
        $bahan->load('komposisi');

        return view('bahan.form', $this->formData($bahan));
    }

    public function update(Request $request, BahanPakan $bahan)
    {
        $data = $this->validated($request, $bahan);
        DB::transaction(function () use ($bahan, $data, $request) {
            $bahan->update($data['bahan']);
            $this->syncKomposisi($bahan, $data['nutrisi'], $request);
        });

        return redirect()->route('bahan.show', $bahan)->with('success', 'Bahan pakan berhasil diperbarui.');
    }

    public function destroy(BahanPakan $bahan)
    {
        $bahan->delete();

        return redirect()->route('bahan.index')->with('success', 'Bahan pakan dihapus. Formulasi lama tetap utuh karena memakai snapshot.');
    }

    public function verifikasi(Request $request, BahanPakan $bahan)
    {
        $status = $request->boolean('terverifikasi');
        $bahan->komposisi()->update(['terverifikasi' => $status]);
        AuditLogger::log($status ? 'diverifikasi' : 'verifikasi dicabut', $bahan);

        return back()->with('success', $status ? 'Seluruh nilai nutrisi ditandai terverifikasi.' : 'Tanda verifikasi dicabut.');
    }

    private function formData(BahanPakan $bahan): array
    {
        return [
            'bahan' => $bahan,
            'kategori' => KategoriBahan::orderBy('urutan')->get(),
            'referensi' => Referensi::orderBy('kode')->get(),
            'nutrisi' => Nutrisi::urut()->get(),
            'komposisi' => $bahan->exists ? $bahan->komposisi->keyBy('nutrisi_id') : collect(),
        ];
    }

    private function validated(Request $request, ?BahanPakan $bahan = null): array
    {
        $bkId = Nutrisi::where('kode', Nutrisi::BK)->value('id');
        $v = $request->validate([
            'kode' => ['required', 'string', 'max:30', Rule::unique('bahan_pakan', 'kode')->ignore($bahan?->id)],
            'nama' => ['required', 'string', 'max:255'],
            'nama_latin' => ['nullable', 'string', 'max:255'],
            'kategori_id' => ['required', 'exists:kategori_bahan,id'],
            'referensi_id' => ['nullable', 'exists:referensi,id'],
            'sumber' => ['nullable', 'string', 'max:1000'],
            'tahun' => ['nullable', 'integer', 'min:1900', 'max:'.(date('Y') + 1)],
            'basis' => ['required', Rule::in(['AF', 'DM'])],
            'harga_per_kg' => ['required', 'numeric', 'min:0'],
            'batas_min_default' => ['required', 'numeric', 'min:0', 'max:100'],
            'batas_maks_default' => ['required', 'numeric', 'min:0', 'max:100', 'gte:batas_min_default'],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'aktif' => ['boolean'],
            'nutrisi' => ['array'],
            'nutrisi.*.nilai' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'nutrisi.*.referensi_id' => ['nullable', 'exists:referensi,id'],
            'nutrisi.*.sumber_ref' => ['nullable', 'string', 'max:255'],
            'nutrisi.*.terverifikasi' => ['nullable', 'boolean'],
            "nutrisi.{$bkId}.nilai" => ['required_if:basis,DM', 'nullable', 'numeric', 'gt:0', 'max:100'],
        ], [
            "nutrisi.{$bkId}.nilai.required_if" => 'Nilai BK wajib diisi untuk data berbasis bahan kering (dasar konversi As-Fed/Dry Matter).',
        ]);

        if (! $v['referensi_id'] && blank($v['sumber'] ?? null)) {
            throw ValidationException::withMessages(['referensi_id' => 'Sumber data wajib diisi: pilih referensi atau tulis sumber.']);
        }

        $nutrisi = $v['nutrisi'] ?? [];
        unset($v['nutrisi']);
        $v['aktif'] = $request->boolean('aktif');

        return ['bahan' => $v, 'nutrisi' => $nutrisi];
    }

    private function syncKomposisi(BahanPakan $bahan, array $nutrisi, Request $request): void
    {
        $bisaVerifikasi = $request->user()->can('verifikasi data');
        foreach (Nutrisi::pluck('id') as $nid) {
            $row = $nutrisi[$nid] ?? [];
            $nilai = $row['nilai'] ?? null;
            $existing = KomposisiNutrisiBahan::where('bahan_id', $bahan->id)->where('nutrisi_id', $nid)->first();
            if ($nilai === null || $nilai === '') {
                // Kosong berarti "tidak tersedia" — TIDAK disimpan sebagai nol.
                $existing?->delete();

                continue;
            }
            $attrs = [
                'nilai' => $nilai,
                'referensi_id' => $row['referensi_id'] ?? $bahan->referensi_id,
                'sumber_ref' => $row['sumber_ref'] ?? null,
                'terverifikasi' => $bisaVerifikasi ? (bool) ($row['terverifikasi'] ?? false) : false,
            ];
            if (! $attrs['sumber_ref']) {
                $attrs['sumber_ref'] = Referensi::find($attrs['referensi_id'])?->kode ?? $bahan->sumber;
            }
            if ($existing) {
                $existing->update($attrs);
            } else {
                KomposisiNutrisiBahan::create($attrs + ['bahan_id' => $bahan->id, 'nutrisi_id' => $nid]);
            }
        }
    }
}
