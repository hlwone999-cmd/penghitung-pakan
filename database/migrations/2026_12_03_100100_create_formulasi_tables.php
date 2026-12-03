<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Data transaksi: formulasi (header + snapshot JSON), detail formulasi,
 * perbandingan, laporan, dan audit log.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('formulasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('ternak_id')->nullable()->constrained('ternak')->nullOnDelete();
            $table->foreignId('fase_id')->nullable()->constrained('fase_produksi')->nullOnDelete();
            $table->string('nama');
            $table->string('metode', 10); // LP, TRIAL
            $table->date('tanggal');
            $table->string('basis', 2); // basis perhitungan kebutuhan
            $table->decimal('jumlah_kg', 14, 4)->default(100); // ukuran batch (kg as-fed)
            $table->decimal('biaya_per_kg', 16, 4)->default(0); // Rp per kg as-fed
            $table->decimal('biaya_per_kg_bk', 16, 4)->default(0); // Rp per kg BK
            $table->decimal('total_biaya', 18, 4)->default(0); // biaya batch
            $table->string('status', 20); // optimal, feasible, infeasible, unbounded
            $table->json('snapshot_data');
            $table->json('hasil_data');
            $table->text('catatan')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('detail_formulasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('formulasi_id')->constrained('formulasi')->cascadeOnDelete();
            $table->foreignId('bahan_id')->nullable()->constrained('bahan_pakan')->nullOnDelete();
            $table->string('nama_bahan');
            $table->decimal('persentase', 10, 4); // % pada basis formulasi
            $table->decimal('persentase_af', 10, 4);
            $table->decimal('persentase_bk', 10, 4);
            $table->decimal('berat', 14, 4); // kg as-fed dalam batch
            $table->decimal('biaya_per_kg', 14, 4); // Rp per kg as-fed
            $table->decimal('total_biaya', 18, 4);
            $table->timestamps();
        });

        Schema::create('perbandingan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('nama');
            $table->json('formulasi_ids');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('laporan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('formulasi_id')->constrained('formulasi')->cascadeOnDelete();
            $table->string('tipe', 10); // PDF, EXCEL
            $table->string('path_file');
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('aksi', 30); // created, updated, deleted, login, export, ...
            $table->string('model_type')->nullable();
            $table->unsignedBigInteger('model_id')->nullable();
            $table->string('label')->nullable();
            $table->json('perubahan')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['model_type', 'model_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('laporan');
        Schema::dropIfExists('perbandingan');
        Schema::dropIfExists('detail_formulasi');
        Schema::dropIfExists('formulasi');
    }
};
