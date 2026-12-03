<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Data master: referensi ilmiah, kategori bahan, nutrisi, bahan pakan,
 * komposisi nutrisi bahan, ternak, fase produksi, kebutuhan nutrisi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referensi', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 40)->unique();
            $table->string('judul');
            $table->string('penulis')->nullable();
            $table->string('penerbit')->nullable();
            $table->unsignedSmallInteger('tahun')->nullable();
            $table->string('jenis', 20)->default('buku'); // buku, jurnal, sni, database, lainnya
            $table->string('doi')->nullable();
            $table->string('url')->nullable();
            $table->boolean('terverifikasi')->default(false);
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('kategori_bahan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama');
            $table->text('deskripsi')->nullable();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('nutrisi', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama');
            $table->string('satuan', 20);
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->text('deskripsi')->nullable();
            $table->timestamps();
        });

        Schema::create('bahan_pakan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama');
            $table->string('nama_latin')->nullable();
            $table->foreignId('kategori_id')->constrained('kategori_bahan')->restrictOnDelete();
            $table->foreignId('referensi_id')->nullable()->constrained('referensi')->nullOnDelete();
            $table->text('sumber')->nullable();
            $table->unsignedSmallInteger('tahun')->nullable();
            $table->string('satuan_default', 10)->default('kg');
            $table->string('basis', 2)->default('AF'); // AF = As-Fed, DM = Dry Matter
            $table->decimal('harga_per_kg', 14, 2)->default(0); // Rp per kg as-fed
            $table->decimal('batas_min_default', 8, 4)->default(0); // % dari ransum
            $table->decimal('batas_maks_default', 8, 4)->default(100);
            $table->text('deskripsi')->nullable();
            $table->boolean('aktif')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('komposisi_nutrisi_bahan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bahan_id')->constrained('bahan_pakan')->cascadeOnDelete();
            $table->foreignId('nutrisi_id')->constrained('nutrisi')->cascadeOnDelete();
            $table->decimal('nilai', 14, 4); // tidak boleh diisi 0 bila tidak diketahui: baris tidak dibuat
            $table->foreignId('referensi_id')->nullable()->constrained('referensi')->nullOnDelete();
            $table->string('sumber_ref')->nullable();
            $table->boolean('terverifikasi')->default(false);
            $table->timestamps();
            $table->unique(['bahan_id', 'nutrisi_id']);
        });

        Schema::create('ternak', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama');
            $table->string('jenis_ternak', 20); // ruminansia, non_ruminansia
            $table->string('basis_kebutuhan', 2)->default('DM'); // basis nilai kebutuhan nutrisi
            $table->text('deskripsi')->nullable();
            $table->timestamps();
        });

        Schema::create('fase_produksi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ternak_id')->constrained('ternak')->cascadeOnDelete();
            $table->string('nama_fase');
            $table->string('keterangan')->nullable();
            $table->decimal('konsumsi_bk_kg', 10, 4)->nullable(); // konsumsi BK (kg/ekor/hari)
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('kebutuhan_nutrisi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ternak_id')->constrained('ternak')->cascadeOnDelete();
            $table->foreignId('fase_id')->constrained('fase_produksi')->cascadeOnDelete();
            $table->foreignId('nutrisi_id')->constrained('nutrisi')->cascadeOnDelete();
            $table->decimal('min_nilai', 14, 4)->nullable();
            $table->decimal('max_nilai', 14, 4)->nullable();
            $table->foreignId('referensi_id')->nullable()->constrained('referensi')->nullOnDelete();
            $table->string('sumber')->nullable();
            $table->boolean('terverifikasi')->default(false);
            $table->timestamps();
            $table->unique(['fase_id', 'nutrisi_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kebutuhan_nutrisi');
        Schema::dropIfExists('fase_produksi');
        Schema::dropIfExists('ternak');
        Schema::dropIfExists('komposisi_nutrisi_bahan');
        Schema::dropIfExists('bahan_pakan');
        Schema::dropIfExists('nutrisi');
        Schema::dropIfExists('kategori_bahan');
        Schema::dropIfExists('referensi');
    }
};
