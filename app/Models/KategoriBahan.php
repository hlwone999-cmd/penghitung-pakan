<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriBahan extends Model
{
    use Auditable;

    protected $table = 'kategori_bahan';

    protected $fillable = ['kode', 'nama', 'deskripsi', 'urutan'];

    public function bahan(): HasMany
    {
        return $this->hasMany(BahanPakan::class, 'kategori_id');
    }
}
