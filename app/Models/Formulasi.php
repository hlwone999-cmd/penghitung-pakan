<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Formulasi extends Model
{
    use Auditable;

    protected $table = 'formulasi';

    public const METODE = ['LP' => 'Linear Programming', 'TRIAL' => 'Trial & Error'];

    public const STATUS = [
        'optimal' => 'Optimal',
        'feasible' => 'Feasible (memenuhi kebutuhan)',
        'infeasible' => 'Infeasible (tidak memenuhi)',
        'unbounded' => 'Unbounded',
    ];

    protected $fillable = [
        'user_id', 'ternak_id', 'fase_id', 'nama', 'metode', 'tanggal', 'basis', 'jumlah_kg',
        'biaya_per_kg', 'biaya_per_kg_bk', 'total_biaya', 'status', 'snapshot_data', 'hasil_data', 'catatan',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'snapshot_data' => 'array',
        'hasil_data' => 'array',
        'jumlah_kg' => 'float',
        'biaya_per_kg' => 'float',
        'biaya_per_kg_bk' => 'float',
        'total_biaya' => 'float',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ternak(): BelongsTo
    {
        return $this->belongsTo(Ternak::class, 'ternak_id');
    }

    public function fase(): BelongsTo
    {
        return $this->belongsTo(FaseProduksi::class, 'fase_id');
    }

    public function detail(): HasMany
    {
        return $this->hasMany(DetailFormulasi::class, 'formulasi_id');
    }

    public function laporan(): HasMany
    {
        return $this->hasMany(Laporan::class, 'formulasi_id');
    }

    public function metodeLabel(): string
    {
        return self::METODE[$this->metode] ?? $this->metode;
    }

    public function statusLabel(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function statusBaik(): bool
    {
        return in_array($this->status, ['optimal', 'feasible'], true);
    }
}
