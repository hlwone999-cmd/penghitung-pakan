<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailFormulasi extends Model
{
    protected $table = 'detail_formulasi';

    protected $fillable = ['formulasi_id', 'bahan_id', 'nama_bahan', 'persentase', 'persentase_af', 'persentase_bk', 'berat', 'biaya_per_kg', 'total_biaya'];

    protected $casts = [
        'persentase' => 'float', 'persentase_af' => 'float', 'persentase_bk' => 'float',
        'berat' => 'float', 'biaya_per_kg' => 'float', 'total_biaya' => 'float',
    ];

    public function formulasi(): BelongsTo
    {
        return $this->belongsTo(Formulasi::class, 'formulasi_id');
    }

    public function bahan(): BelongsTo
    {
        return $this->belongsTo(BahanPakan::class, 'bahan_id');
    }
}
