<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bahan tanpa data BK (mis. tabel P3UB yang hanya as-fed) membuat nilai
 * basis bahan kering tidak dapat dihitung — disimpan NULL, bukan nol.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('formulasi', fn (Blueprint $t) => $t->decimal('biaya_per_kg_bk', 16, 4)->nullable()->default(null)->change());
        Schema::table('detail_formulasi', fn (Blueprint $t) => $t->decimal('persentase_bk', 10, 4)->nullable()->change());
    }

    public function down(): void
    {
        Schema::table('formulasi', fn (Blueprint $t) => $t->decimal('biaya_per_kg_bk', 16, 4)->default(0)->change());
        Schema::table('detail_formulasi', fn (Blueprint $t) => $t->decimal('persentase_bk', 10, 4)->change());
    }
};
