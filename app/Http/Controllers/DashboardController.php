<?php

namespace App\Http\Controllers;

use App\Models\BahanPakan;
use App\Models\Formulasi;
use App\Models\KategoriBahan;
use App\Models\KomposisiNutrisiBahan;
use App\Models\Referensi;
use App\Models\Ternak;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $semua = $user->can('lihat semua formulasi');
        $q = Formulasi::query()->when(! $semua, fn ($q) => $q->where('user_id', $user->id));

        $statBiaya = (clone $q)->selectRaw('metode, COUNT(*) as jumlah, AVG(biaya_per_kg) as rata, MIN(biaya_per_kg) as minimum')
            ->groupBy('metode')->get()->keyBy('metode');

        return view('dashboard', [
            'jumlahBahan' => BahanPakan::count(),
            'jumlahTernak' => Ternak::count(),
            'jumlahReferensi' => Referensi::count(),
            'jumlahFormulasi' => (clone $q)->count(),
            'persenTerverifikasi' => ($total = KomposisiNutrisiBahan::count()) ? round(KomposisiNutrisiBahan::where('terverifikasi', true)->count() / $total * 100, 1) : 0,
            'kategori' => KategoriBahan::withCount('bahan')->orderBy('urutan')->get(),
            'terbaru' => (clone $q)->with(['ternak', 'fase', 'user'])->latest()->limit(6)->get(),
            'statBiaya' => $statBiaya,
            'tren' => (clone $q)->latest()->limit(12)->get(['id', 'nama', 'metode', 'biaya_per_kg', 'created_at'])->reverse()->values(),
        ]);
    }
}
