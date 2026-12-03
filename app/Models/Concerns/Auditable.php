<?php

namespace App\Models\Concerns;

use App\Support\AuditLogger;
use Illuminate\Database\Eloquent\Model;

/**
 * Mencatat setiap create/update/delete model ke tabel audit_logs (R-12).
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function (Model $model) {
            AuditLogger::log('dibuat', $model, ['baru' => $model->auditAttributes($model->getAttributes())]);
        });

        static::updated(function (Model $model) {
            $changes = $model->getChanges();
            unset($changes['updated_at']);
            if ($changes === []) {
                return;
            }
            $old = array_intersect_key($model->getOriginal(), $changes);
            AuditLogger::log('diubah', $model, [
                'lama' => $model->auditAttributes($old),
                'baru' => $model->auditAttributes($changes),
            ]);
        });

        static::deleted(function (Model $model) {
            AuditLogger::log('dihapus', $model, ['lama' => $model->auditAttributes($model->getOriginal())]);
        });
    }

    /** Buang kolom besar / sensitif agar log tetap ringkas. */
    public function auditAttributes(array $attributes): array
    {
        $hidden = array_merge(['password', 'remember_token', 'snapshot_data', 'hasil_data'], $this->auditExclude ?? []);

        return array_diff_key($attributes, array_flip($hidden));
    }

    public function auditLabel(): string
    {
        return (string) ($this->nama ?? $this->name ?? $this->nama_fase ?? $this->kode ?? ('#'.$this->getKey()));
    }
}
