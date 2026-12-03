<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\BahanPakanController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FormulasiController;
use App\Http\Controllers\ImporController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\NutrisiController;
use App\Http\Controllers\PerbandinganController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReferensiController;
use App\Http\Controllers\TernakController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : view('welcome'))->name('home');

Route::middleware(['auth', 'aktif'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // ---------- Data master ----------
    Route::middleware('permission:data.kelola')->group(function () {
        Route::post('bahan/impor-p3ub', [ImporController::class, 'p3ub'])->name('bahan.impor-p3ub');
        Route::resource('bahan', BahanPakanController::class)->parameters(['bahan' => 'bahan'])->except(['index', 'show']);
        Route::resource('ternak', TernakController::class)->except(['index', 'show']);
        Route::get('ternak/{ternak}/fase/create', [TernakController::class, 'createFase'])->name('fase.create');
        Route::post('ternak/{ternak}/fase', [TernakController::class, 'storeFase'])->name('fase.store');
        Route::get('fase/{fase}/edit', [TernakController::class, 'editFase'])->name('fase.edit');
        Route::put('fase/{fase}', [TernakController::class, 'updateFase'])->name('fase.update');
        Route::delete('fase/{fase}', [TernakController::class, 'destroyFase'])->name('fase.destroy');
        Route::resource('referensi', ReferensiController::class)->parameters(['referensi' => 'referensi'])->except(['index', 'show']);
        Route::resource('nutrisi', NutrisiController::class)->parameters(['nutrisi' => 'nutrisi'])->only(['create', 'store', 'edit', 'update']);
    });
    Route::middleware('permission:data.verifikasi')->group(function () {
        Route::post('bahan/verifikasi-massal', [BahanPakanController::class, 'verifikasiMassal'])->name('bahan.verifikasi-massal');
        Route::post('bahan/{bahan}/verifikasi', [BahanPakanController::class, 'verifikasi'])->name('bahan.verifikasi');
    });
    Route::middleware('permission:data.lihat')->group(function () {
        Route::get('bahan', [BahanPakanController::class, 'index'])->name('bahan.index');
        Route::get('bahan/{bahan}', [BahanPakanController::class, 'show'])->name('bahan.show')->withTrashed();
        Route::get('ternak', [TernakController::class, 'index'])->name('ternak.index');
        Route::get('ternak/{ternak}', [TernakController::class, 'show'])->name('ternak.show');
        Route::get('referensi', [ReferensiController::class, 'index'])->name('referensi.index');
        Route::get('nutrisi', [NutrisiController::class, 'index'])->name('nutrisi.index');
    });

    // ---------- Formulasi ----------
    Route::middleware('permission:formulasi.simulasi')->group(function () {
        Route::get('formulasi/baru', [FormulasiController::class, 'create'])->name('formulasi.create');
        Route::get('formulasi/data/{fase}', [FormulasiController::class, 'data'])->name('formulasi.data');
        Route::post('formulasi/optimasi', [FormulasiController::class, 'optimasi'])->name('formulasi.optimasi')->middleware('throttle:60,1');
        Route::post('formulasi/hitung', [FormulasiController::class, 'hitung'])->name('formulasi.hitung')->middleware('throttle:120,1');
    });
    Route::post('formulasi', [FormulasiController::class, 'store'])->name('formulasi.store')->middleware('permission:formulasi.simpan');
    Route::get('riwayat', [FormulasiController::class, 'index'])->name('formulasi.index');
    Route::get('formulasi/{formulasi}', [FormulasiController::class, 'show'])->name('formulasi.show');
    Route::patch('formulasi/{formulasi}', [FormulasiController::class, 'update'])->name('formulasi.update');
    Route::delete('formulasi/{formulasi}', [FormulasiController::class, 'destroy'])->name('formulasi.destroy');
    Route::post('formulasi/{formulasi}/reproduksi', [FormulasiController::class, 'reproduksi'])->name('formulasi.reproduksi');
    Route::get('formulasi/{formulasi}/model-lp', [FormulasiController::class, 'modelLp'])->name('formulasi.model-lp');

    // ---------- Perbandingan ----------
    Route::get('perbandingan', [PerbandinganController::class, 'index'])->name('perbandingan.index');
    Route::get('perbandingan/lihat', [PerbandinganController::class, 'lihat'])->name('perbandingan.lihat');
    Route::post('perbandingan', [PerbandinganController::class, 'store'])->name('perbandingan.store');
    Route::get('perbandingan/{perbandingan}', [PerbandinganController::class, 'show'])->name('perbandingan.show');
    Route::delete('perbandingan/{perbandingan}', [PerbandinganController::class, 'destroy'])->name('perbandingan.destroy');

    // ---------- Laporan ----------
    Route::get('formulasi/{formulasi}/pdf', [LaporanController::class, 'pdf'])->name('laporan.pdf');
    Route::get('formulasi/{formulasi}/excel', [LaporanController::class, 'excel'])->name('laporan.excel');
    Route::get('laporan/perbandingan/pdf', [LaporanController::class, 'perbandinganPdf'])->name('laporan.perbandingan.pdf');
    Route::get('laporan/perbandingan/excel', [LaporanController::class, 'perbandinganExcel'])->name('laporan.perbandingan.excel');
    Route::get('laporan', [LaporanController::class, 'arsip'])->name('laporan.index');
    Route::get('laporan/{laporan}/unduh', [LaporanController::class, 'unduhArsip'])->name('laporan.unduh');

    // ---------- Admin ----------
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::middleware('permission:pengguna.kelola')->group(function () {
            Route::resource('users', UserController::class)->except('show');
            Route::resource('roles', RoleController::class)->except('show');
        });
        Route::get('audit', [AuditLogController::class, 'index'])->name('audit')->middleware('permission:audit.lihat');
    });
});

require __DIR__.'/auth.php';
