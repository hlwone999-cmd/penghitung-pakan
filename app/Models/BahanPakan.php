<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BahanPakan extends Model
{
    use Auditable;

    protected $table = 'bahan_pakan';

    public const BASIS = ['AF' => 'As-Fed (segar/seperti diberikan)', 'DM' => 'Dry Matter (bahan kering)'];

    protected $fillable = [
        'kode', 'nama', 'nama_latin', 'kategori_id', 'referensi_id', 'sumber', 'tahun', 'satuan_default',
        'basis', 'harga_per_kg', 'batas_min_default', 'batas_maks_default', 'deskripsi', 'aktif', 'created_by',
    ];

    protected $casts = [
        'aktif' => 'boolean',
        'harga_per_kg' => 'float',
        'batas_min_default' => 'float',
        'batas_maks_default' => 'float',
        'tahun' => 'integer',
    ];

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriBahan::class, 'kategori_id');
    }

    public function referensi(): BelongsTo
    {
        return $this->belongsTo(Referensi::class, 'referensi_id');
    }

    public function komposisi(): HasMany
    {
        return $this->hasMany(KomposisiNutrisiBahan::class, 'bahan_id');
    }

    /** Apakah ada nilai nutrisi yang belum terverifikasi. */
    public function punyaDataBelumTerverifikasi(): bool
    {
        return $this->komposisi->contains(fn ($k) => ! $k->terverifikasi);
    }

    public function nilai(string $kodeNutrisi): ?float
    {
        $row = $this->komposisi->first(fn ($k) => $k->nutrisi?->kode === $kodeNutrisi);

        return $row ? (float) $row->nilai : null;
    }
}
