<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CriteriaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DatasetController;
use App\Http\Controllers\RankingController;
use App\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Route;

// ---------- Tamu (belum login) ----------
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.process');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.process');
});

// ---------- Halaman admin (wajib login) ----------
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', fn () => redirect()->route('dashboard'));
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Kelola Kriteria + matriks perbandingan berpasangan AHP
    Route::post('/kriteria/ahp', [CriteriaController::class, 'saveAhp'])->name('kriteria.ahp');
    Route::resource('kriteria', CriteriaController::class)
        ->parameters(['kriteria' => 'criteria'])
        ->except(['show']);

    // Kelola Supplier
    Route::resource('supplier', SupplierController::class)->except(['show']);

    // Dataset (matriks keputusan, import & export CSV)
    Route::get('/dataset', [DatasetController::class, 'index'])->name('dataset.index');
    Route::post('/dataset/import', [DatasetController::class, 'import'])->name('dataset.import');
    Route::get('/dataset/export', [DatasetController::class, 'export'])->name('dataset.export');
    Route::get('/dataset/contoh', [DatasetController::class, 'sample'])->name('dataset.sample');

    // Ranking TOPSIS
    Route::get('/ranking', [RankingController::class, 'index'])->name('ranking.index');
    Route::post('/ranking/hitung', [RankingController::class, 'calculate'])->name('ranking.calculate');
});
