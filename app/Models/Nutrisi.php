<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Nutrisi extends Model
{
    use Auditable;

    protected $table = 'nutrisi';

    /** Kode nutrisi bahan kering (dasar konversi As-Fed <-> Dry Matter). */
    public const BK = 'BK';

    protected $fillable = ['kode', 'nama', 'satuan', 'urutan', 'deskripsi'];

    public function scopeUrut($query)
    {
        return $query->orderBy('urutan')->orderBy('id');
    }

    public function label(): string
    {
        return $this->kode.' ('.$this->satuan.')';
    }
}
