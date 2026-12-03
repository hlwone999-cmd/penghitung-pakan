<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\BahanPakanController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FormulasiController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\NutrisiController;
use App\Http\Controllers\PerbandinganController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReferensiController;
use App\Http\Controllers\TernakController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : view('welcome'))->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // ---------- Data master: tulis (harus didefinisikan sebelum route {param}) ----------
    Route::middleware('can:kelola data master')->group(function () {
        Route::get('bahan-pakan/tambah', [BahanPakanController::class, 'create'])->name('bahan.create');
        Route::post('bahan-pakan', [BahanPakanController::class, 'store'])->name('bahan.store');
        Route::get('bahan-pakan/{bahan}/edit', [BahanPakanController::class, 'edit'])->name('bahan.edit');
        Route::put('bahan-pakan/{bahan}', [BahanPakanController::class, 'update'])->name('bahan.update');
        Route::delete('bahan-pakan/{bahan}', [BahanPakanController::class, 'destroy'])->name('bahan.destroy');

        Route::get('ternak/tambah', [TernakController::class, 'create'])->name('ternak.create');
        Route::post('ternak', [TernakController::class, 'store'])->name('ternak.store');
        Route::get('ternak/{ternak}/edit', [TernakController::class, 'edit'])->name('ternak.edit');
        Route::put('ternak/{ternak}', [TernakController::class, 'update'])->name('ternak.update');
        Route::delete('ternak/{ternak}', [TernakController::class, 'destroy'])->name('ternak.destroy');
        Route::post('ternak/{ternak}/fase', [TernakController::class, 'storeFase'])->name('fase.store');
        Route::put('fase/{fase}', [TernakController::class, 'updateFase'])->name('fase.update');
        Route::delete('fase/{fase}', [TernakController::class, 'destroyFase'])->name('fase.destroy');
        Route::get('fase/{fase}/kebutuhan', [TernakController::class, 'editKebutuhan'])->name('kebutuhan.edit');
        Route::put('fase/{fase}/kebutuhan', [TernakController::class, 'updateKebutuhan'])->name('kebutuhan.update');

        Route::get('referensi/tambah', [ReferensiController::class, 'create'])->name('referensi.create');
        Route::post('referensi', [ReferensiController::class, 'store'])->name('referensi.store');
        Route::get('referensi/{referensi}/edit', [ReferensiController::class, 'edit'])->name('referensi.edit');
        Route::put('referensi/{referensi}', [ReferensiController::class, 'update'])->name('referensi.update');
        Route::delete('referensi/{referensi}', [ReferensiController::class, 'destroy'])->name('referensi.destroy');

        Route::post('nutrisi', [NutrisiController::class, 'store'])->name('nutrisi.store');
        Route::put('nutrisi/{nutrisi}', [NutrisiController::class, 'update'])->name('nutrisi.update');
        Route::delete('nutrisi/{nutrisi}', [NutrisiController::class, 'destroy'])->name('nutrisi.destroy');
    });

    Route::post('bahan-pakan/{bahan}/verifikasi', [BahanPakanController::class, 'verifikasi'])
        ->middleware('can:verifikasi data')->name('bahan.verifikasi');

    // ---------- Data master: baca ----------
    Route::middleware('can:lihat data referensi')->group(function () {
        Route::get('bahan-pakan', [BahanPakanController::class, 'index'])->name('bahan.index');
        Route::get('bahan-pakan/{bahan}', [BahanPakanController::class, 'show'])->name('bahan.show');
        Route::get('ternak', [TernakController::class, 'index'])->name('ternak.index');
        Route::get('ternak/{ternak}', [TernakController::class, 'show'])->name('ternak.show');
        Route::get('referensi', [ReferensiController::class, 'index'])->name('referensi.index');
        Route::get('nutrisi', [NutrisiController::class, 'index'])->name('nutrisi.index');
    });

    // ---------- Workspace formulasi ----------
    Route::middleware('can:jalankan simulasi')->prefix('formulasi')->name('formulasi.')->group(function () {
        Route::get('baru', [FormulasiController::class, 'workspace'])->name('workspace');
        Route::get('kebutuhan/{fase}', [FormulasiController::class, 'kebutuhan'])->name('kebutuhan');
        Route::post('siapkan', [FormulasiController::class, 'siapkan'])->middleware('throttle:120,1')->name('siapkan');
        Route::post('optimasi', [FormulasiController::class, 'optimasi'])->middleware('throttle:60,1')->name('optimasi');
        Route::post('evaluasi', [FormulasiController::class, 'evaluasi'])->middleware('throttle:120,1')->name('evaluasi');
    });
    Route::post('formulasi', [FormulasiController::class, 'store'])->middleware('can:simpan formulasi')->name('formulasi.store');

    // ---------- Riwayat, perbandingan, laporan ----------
    Route::middleware('can:lihat riwayat formulasi')->group(function () {
        Route::get('formulasi', [FormulasiController::class, 'index'])->name('formulasi.index');
        Route::get('formulasi/{formulasi}', [FormulasiController::class, 'show'])->name('formulasi.show');
        Route::post('formulasi/{formulasi}/ulang', [FormulasiController::class, 'ulang'])->name('formulasi.ulang');
        Route::delete('formulasi/{formulasi}', [FormulasiController::class, 'destroy'])->name('formulasi.destroy');

        Route::get('perbandingan', [PerbandinganController::class, 'index'])->name('perbandingan.index');
        Route::get('perbandingan/bandingkan', [PerbandinganController::class, 'bandingkan'])->name('perbandingan.bandingkan');
        Route::post('perbandingan', [PerbandinganController::class, 'store'])->name('perbandingan.store');
        Route::get('perbandingan/{perbandingan}', [PerbandinganController::class, 'show'])->name('perbandingan.show');
        Route::delete('perbandingan/{perbandingan}', [PerbandinganController::class, 'destroy'])->name('perbandingan.destroy');

        Route::get('formulasi/{formulasi}/pdf', [LaporanController::class, 'pdf'])->name('laporan.pdf');
        Route::get('formulasi/{formulasi}/excel', [LaporanController::class, 'excel'])->name('laporan.excel');
    });

    // ---------- Administrasi ----------
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::middleware('can:kelola pengguna')->group(function () {
            Route::get('pengguna', [UserController::class, 'index'])->name('users.index');
            Route::post('pengguna', [UserController::class, 'store'])->name('users.store');
            Route::put('pengguna/{user}', [UserController::class, 'update'])->name('users.update');
            Route::delete('pengguna/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        });
        Route::middleware('can:kelola peran')->group(function () {
            Route::get('peran', [RoleController::class, 'index'])->name('roles.index');
            Route::post('peran', [RoleController::class, 'store'])->name('roles.store');
            Route::put('peran/{role}', [RoleController::class, 'update'])->name('roles.update');
            Route::delete('peran/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
        });
        Route::get('audit-log', [AuditLogController::class, 'index'])->middleware('can:lihat audit log')->name('audit.index');
    });
});

require __DIR__.'/auth.php';
