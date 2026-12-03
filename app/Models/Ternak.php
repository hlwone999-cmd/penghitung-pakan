<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ternak extends Model
{
    use Auditable;

    protected $table = 'ternak';

    public const JENIS = ['ruminansia' => 'Ruminansia', 'non_ruminansia' => 'Non-ruminansia'];

    protected $fillable = ['kode', 'nama', 'jenis_ternak', 'basis_kebutuhan', 'deskripsi'];

    public function fase(): HasMany
    {
        return $this->hasMany(FaseProduksi::class, 'ternak_id')->orderBy('urutan')->orderBy('id');
    }

    public function jenisLabel(): string
    {
        return self::JENIS[$this->jenis_ternak] ?? $this->jenis_ternak;
    }
}
