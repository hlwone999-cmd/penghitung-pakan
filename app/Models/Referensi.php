<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Referensi extends Model
{
    use Auditable;

    protected $table = 'referensi';

    public const JENIS = ['buku' => 'Buku', 'jurnal' => 'Jurnal', 'sni' => 'SNI', 'database' => 'Database daring', 'lainnya' => 'Lainnya'];

    protected $fillable = ['kode', 'judul', 'penulis', 'penerbit', 'tahun', 'jenis', 'doi', 'url', 'terverifikasi', 'catatan'];

    protected $casts = ['terverifikasi' => 'boolean', 'tahun' => 'integer'];

    public function bahan(): HasMany
    {
        return $this->hasMany(BahanPakan::class, 'referensi_id');
    }

    public function sitasi(): string
    {
        $parts = array_filter([
            $this->penulis,
            $this->tahun ? '('.$this->tahun.')' : null,
            $this->judul.'.',
            $this->penerbit ? $this->penerbit.'.' : null,
            $this->doi ? 'DOI: '.$this->doi : ($this->url ?: null),
        ]);

        return implode(' ', $parts);
    }

    public function auditLabel(): string
    {
        return $this->kode;
    }
}
