<?php

namespace App\Http\Controllers;

use App\Models\BahanPakan;
use App\Models\FaseProduksi;
use App\Models\Formulasi;
use App\Models\KategoriBahan;
use App\Models\Nutrisi;
use App\Models\Ternak;
use App\Services\Formulasi\FormulationService;
use App\Services\Lp\SolverFactory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FormulasiController extends Controller
{
    public function __construct(private FormulationService $service) {}

    /** Riwayat formulasi. */
    public function index(Request $request)
    {
        $user = $request->user();
        $formulasi = Formulasi::with(['ternak', 'fase', 'user'])
            ->when(! $user->can('lihat semua formulasi'), fn ($q) => $q->where('user_id', $user->id))
            ->when($request->filled('q'), fn ($q) => $q->where('nama', 'like', '%'.$request->string('q').'%'))
            ->when($request->filled('metode'), fn ($q) => $q->where('metode', $request->string('metode')))
            ->when($request->filled('ternak'), fn ($q) => $q->where('ternak_id', $request->integer('ternak')))
            ->latest()->paginate(20)->withQueryString();

        return view('formulasi.index', ['formulasi' => $formulasi, 'ternak' => Ternak::orderBy('nama')->get()]);
    }

    /** Workspace formulasi (LP + Trial and Error). */
    public function workspace(Request $request)
    {
        $prefill = null;
        if ($request->filled('dari')) {
            $f = Formulasi::findOrFail($request->integer('dari'));
            $this->authorize('view', $f);
            $snap = $f->snapshot_data;
            $komposisi = $f->hasil_data['komposisi'] ?? [];
            $prefill = [
                'ternak_id' => $snap['ternak']['id'],
                'fase_id' => $snap['fase']['id'],
                'jumlah_kg' => $snap['jumlah_kg'],
                'nama' => $f->nama.' (revisi)',
                'items' => collect($snap['bahan'])->map(fn ($b) => [
                    'bahan_id' => $b['id'], 'harga' => $b['harga'], 'min' => $b['min'], 'max' => $b['max'],
                    'persen' => (float) ($komposisi[$b['id']] ?? 0),
                ])->values(),
                'kebutuhan' => collect($snap['kebutuhan'])->map(fn ($k) => ['nutrisi_id' => $k['nutrisi_id'], 'min' => $k['min'], 'max' => $k['max']])->values(),
            ];
        }

        return view('formulasi.workspace', [
            'ternak' => Ternak::with('fase')->orderBy('jenis_ternak')->orderBy('nama')->get(),
            'kategori' => KategoriBahan::orderBy('urutan')->get(['id', 'kode', 'nama']),
            'bahan' => BahanPakan::with(['kategori', 'komposisi.nutrisi'])->where('aktif', true)->orderBy('kode')->get()
                ->map(fn ($b) => [
                    'id' => $b->id, 'kode' => $b->kode, 'nama' => $b->nama, 'kategori' => $b->kategori?->kode, 'kategori_nama' => $b->kategori?->nama,
                    'harga' => (float) $b->harga_per_kg, 'min' => (float) $b->batas_min_default, 'max' => (float) $b->batas_maks_default,
                    'basis' => $b->basis, 'sumber' => $b->sumber, 'verif' => ! $b->punyaDataBelumTerverifikasi(),
                    'ringkas' => ['BK' => $b->nilai('BK'), 'PK' => $b->nilai('PK'), 'EM' => $b->nilai('EM'), 'TDN' => $b->nilai('TDN')],
                ])->values(),
            'nutrisi' => Nutrisi::urut()->get(['id', 'kode', 'nama', 'satuan']),
            'prefill' => $prefill,
            'jumlahKgDefault' => config('formulasi.jumlah_kg_default'),
            'solvers' => SolverFactory::daftar(),
        ]);
    }

    public function kebutuhan(FaseProduksi $fase): JsonResponse
    {
        $fase->load(['ternak', 'kebutuhan.nutrisi', 'kebutuhan.referensi']);

        return response()->json([
            'fase' => ['id' => $fase->id, 'nama_fase' => $fase->nama_fase, 'konsumsi_bk_kg' => $fase->konsumsi_bk_kg, 'keterangan' => $fase->keterangan],
            'ternak' => ['id' => $fase->ternak->id, 'nama' => $fase->ternak->nama, 'jenis_ternak' => $fase->ternak->jenis_ternak, 'basis' => $fase->ternak->basis_kebutuhan],
            'kebutuhan' => $fase->kebutuhan->sortBy(fn ($k) => $k->nutrisi?->urutan)->values()->map(fn ($k) => [
                'nutrisi_id' => $k->nutrisi_id, 'kode' => $k->nutrisi?->kode, 'nama' => $k->nutrisi?->nama, 'satuan' => $k->nutrisi?->satuan,
                'min' => $k->min_nilai, 'max' => $k->max_nilai, 'sumber' => $k->referensi?->kode ?? $k->sumber, 'terverifikasi' => $k->terverifikasi,
            ]),
        ]);
    }

    /** Snapshot data untuk perhitungan real-time Trial and Error di browser. */
    public function siapkan(Request $request): JsonResponse
    {
        return response()->json(['snapshot' => $this->service->snapshot($this->validateInput($request))]);
    }

    /** Jalankan optimasi LP. */
    public function optimasi(Request $request): JsonResponse
    {
        $input = $this->validateInput($request);
        $request->validate(['solver' => ['nullable', Rule::in(['native', 'lp_solve'])]]);
        $snapshot = $this->service->snapshot($input);

        return response()->json([
            'snapshot' => $snapshot,
            'hasil' => $this->service->optimasi($snapshot, $request->input('solver')),
        ]);
    }

    /** Evaluasi komposisi trial di server (verifikasi hasil hitung browser). */
    public function evaluasi(Request $request): JsonResponse
    {
        $input = $this->validateInput($request, true);
        $snapshot = $this->service->snapshot($input);

        return response()->json(['hasil' => $this->service->trial($snapshot, $this->komposisi($input))]);
    }

    /** Simpan formulasi + snapshot. Hasil dihitung ulang di server, tidak mempercayai klien. */
    public function store(Request $request)
    {
        $input = $this->validateInput($request, $request->input('metode') === 'TRIAL');
        $meta = $request->validate([
            'metode' => ['required', Rule::in(['LP', 'TRIAL'])],
            'nama' => ['required', 'string', 'max:255'],
            'catatan' => ['nullable', 'string', 'max:5000'],
            'solver' => ['nullable', Rule::in(['native', 'lp_solve'])],
        ]);
        $snapshot = $this->service->snapshot($input);
        $hasil = $meta['metode'] === 'LP'
            ? $this->service->optimasi($snapshot, $meta['solver'] ?? null)
            : $this->service->trial($snapshot, $this->komposisi($input));

        if (empty($hasil['evaluasi'])) {
            return response()->json(['message' => 'Formulasi LP tidak memiliki solusi sehingga tidak dapat disimpan.'], 422);
        }

        $f = $this->service->simpan($request->user(), $snapshot, $hasil, $meta['nama'], $meta['catatan'] ?? null);

        return response()->json(['id' => $f->id, 'url' => route('formulasi.show', $f), 'message' => 'Formulasi tersimpan beserta snapshot data.']);
    }

    public function show(Formulasi $formulasi)
    {
        $this->authorize('view', $formulasi);
        $formulasi->load(['user', 'detail', 'laporan']);

        return view('formulasi.show', ['f' => $formulasi, 'ulang' => session('ulang')]);
    }

    /** Ulangi perhitungan dari snapshot tersimpan (reproduktibilitas). */
    public function ulang(Formulasi $formulasi)
    {
        $this->authorize('view', $formulasi);
        $snap = $formulasi->snapshot_data;
        $hasil = $formulasi->metode === 'LP'
            ? $this->service->optimasi($snap)
            : $this->service->trial($snap, $formulasi->hasil_data['komposisi'] ?? []);

        $lama = $formulasi->hasil_data['komposisi'] ?? [];
        $baru = $hasil['komposisi'] ?? [];
        $maxDiff = 0.0;
        foreach (array_unique(array_merge(array_keys($lama), array_keys($baru))) as $k) {
            $maxDiff = max($maxDiff, abs((float) ($lama[$k] ?? 0) - (float) ($baru[$k] ?? 0)));
        }

        return redirect()->route('formulasi.show', $formulasi)->with('ulang', [
            'status' => $hasil['status'],
            'biaya' => $hasil['evaluasi']['biaya']['per_kg_af'] ?? null,
            'selisih_maks' => round($maxDiff, 4),
            'identik' => $maxDiff <= 1e-4 && ($hasil['status'] === $formulasi->status),
            'solver' => $hasil['solver'] ?? 'Kalkulator nutrisi',
        ]);
    }

    public function destroy(Formulasi $formulasi)
    {
        $this->authorize('delete', $formulasi);
        $formulasi->delete();

        return redirect()->route('formulasi.index')->with('success', 'Formulasi dihapus.');
    }

    private function validateInput(Request $request, bool $denganPersen = false): array
    {
        return $request->validate([
            'fase_id' => ['required', 'integer', 'exists:fase_produksi,id'],
            'jumlah_kg' => ['nullable', 'numeric', 'min:0.001', 'max:1000000'],
            'items' => ['required', 'array', 'min:1', 'max:80'],
            'items.*.bahan_id' => ['required', 'integer', 'distinct', 'exists:bahan_pakan,id'],
            'items.*.harga' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'items.*.min' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.max' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.persen' => [$denganPersen ? 'required' : 'nullable', 'numeric', 'min:0', 'max:100'],
            'kebutuhan' => ['nullable', 'array'],
            'kebutuhan.*.nutrisi_id' => ['required', 'integer', 'exists:nutrisi,id'],
            'kebutuhan.*.min' => ['nullable', 'numeric', 'min:0'],
            'kebutuhan.*.max' => ['nullable', 'numeric', 'min:0'],
        ], [
            'items.required' => 'Pilih minimal satu bahan pakan.',
        ]);
    }

    private function komposisi(array $input): array
    {
        $k = [];
        foreach ($input['items'] as $it) {
            $k[(int) $it['bahan_id']] = round((float) ($it['persen'] ?? 0), 4);
        }

        return $k;
    }
}
