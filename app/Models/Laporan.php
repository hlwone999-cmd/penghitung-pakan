<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Laporan extends Model
{
    protected $table = 'laporan';

    protected $fillable = ['user_id', 'formulasi_id', 'tipe', 'path_file'];

    public function formulasi(): BelongsTo
    {
        return $this->belongsTo(Formulasi::class, 'formulasi_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
