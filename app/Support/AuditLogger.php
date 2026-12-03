<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AuditLogger
{
    public static function log(string $aksi, ?Model $model = null, ?array $perubahan = null, ?string $label = null): void
    {
        $request = app()->runningInConsole() ? null : request();

        AuditLog::create([
            'user_id' => Auth::id(),
            'aksi' => $aksi,
            'model_type' => $model ? class_basename($model) : null,
            'model_id' => $model?->getKey(),
            'label' => $label ?? ($model && method_exists($model, 'auditLabel') ? Str::limit($model->auditLabel(), 250) : null),
            'perubahan' => $perubahan,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? Str::limit((string) $request->userAgent(), 250, '') : null,
        ]);
    }
}
