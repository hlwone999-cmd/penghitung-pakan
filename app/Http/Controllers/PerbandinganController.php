<?php

namespace App\Http\Controllers;

use App\Models\Formulasi;
use App\Models\Perbandingan;
use Illuminate\Http\Request;

class PerbandinganController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $semua = $user->can('lihat semua formulasi');

        return view('perbandingan.index', [
            'tersimpan' => Perbandingan::when(! $semua, fn ($q) => $q->where('user_id', $user->id))->latest()->get(),
            'formulasi' => Formulasi::with(['ternak', 'fase', 'user'])->when(! $semua, fn ($q) => $q->where('user_id', $user->id))->latest()->limit(200)->get(),
        ]);
    }

    public function bandingkan(Request $request)
    {
        $request->validate(['ids' => ['required', 'array', 'min:2', 'max:6'], 'ids.*' => ['integer']], ['ids.min' => 'Pilih minimal 2 formulasi untuk dibandingkan.']);

        return $this->render($request, $request->input('ids'));
    }

    public function show(Request $request, Perbandingan $perbandingan)
    {
        abort_unless($perbandingan->user_id === $request->user()->id || $request->user()->can('lihat semua formulasi'), 403);

        return $this->render($request, $perbandingan->formulasi_ids, $perbandingan);
    }

    public function store(Request $request)
    {
        $v = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'catatan' => ['nullable', 'string', 'max:5000'],
            'ids' => ['required', 'array', 'min:2', 'max:6'],
            'ids.*' => ['integer', 'exists:formulasi,id'],
        ]);
        foreach (Formulasi::whereIn('id', $v['ids'])->get() as $f) {
            $this->authorize('view', $f);
        }
        $p = Perbandingan::create(['user_id' => $request->user()->id, 'nama' => $v['nama'], 'catatan' => $v['catatan'] ?? null, 'formulasi_ids' => array_map('intval', $v['ids'])]);

        return redirect()->route('perbandingan.show', $p)->with('success', 'Grup perbandingan disimpan.');
    }

    public function destroy(Request $request, Perbandingan $perbandingan)
    {
        abort_unless($perbandingan->user_id === $request->user()->id || $request->user()->can('lihat semua formulasi'), 403);
        $perbandingan->delete();

        return redirect()->route('perbandingan.index')->with('success', 'Grup perbandingan dihapus.');
    }

    private function render(Request $request, array $ids, ?Perbandingan $grup = null)
    {
        $items = Formulasi::whereIn('id', $ids)->get()->sortBy(fn ($f) => array_search($f->id, $ids))->values();
        foreach ($items as $f) {
            $this->authorize('view', $f);
        }
        abort_if($items->count() < 2, 404, 'Formulasi untuk dibandingkan tidak ditemukan.');

        // Satukan daftar bahan & nutrisi dari semua formulasi.
        $bahan = [];
        $nutrisi = [];
        foreach ($items as $f) {
            foreach ($f->hasil_data['evaluasi']['bahan'] ?? [] as $b) {
                if ($b['persen'] > 0) {
                    $bahan[$b['kode']] = $b['nama'];
                }
            }
            foreach ($f->hasil_data['evaluasi']['nutrisi'] ?? [] as $n) {
                $nutrisi[$n['kode']] ??= ['nama' => $n['nama'], 'satuan' => $n['satuan']];
            }
        }
        ksort($bahan);

        return view('perbandingan.show', [
            'items' => $items,
            'bahan' => $bahan,
            'nutrisi' => $nutrisi,
            'grup' => $grup,
            'campuranTernak' => $items->pluck('fase_id')->unique()->count() > 1,
        ]);
    }
}
