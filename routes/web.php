<?php

use App\Http\Controllers\KartuKeluargaController;
use App\Http\Controllers\KopdesController;
use App\Http\Controllers\PembelianBerasController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::middleware('role:developer,admin_pusat')->group(function () {
        Route::resource('kopdes', KopdesController::class)->except(['show']);
        Route::resource('users', UserManagementController::class)->except(['show']);
    });

    Route::middleware('role:developer,admin_pusat,admin_kopdes_daerah')->group(function () {
        Route::post('kartu-keluarga/scan-foto', [KartuKeluargaController::class, 'scanFoto'])->name('kartu-keluarga.scan-foto');
        Route::resource('kartu-keluarga', KartuKeluargaController::class)->except(['edit', 'update']);
        Route::post('kartu-keluarga/{kartuKeluarga}/anggota', [KartuKeluargaController::class, 'storeAnggota'])->name('kartu-keluarga.anggota.store');
        Route::delete('kartu-keluarga/{kartuKeluarga}/anggota/{anggota}', [KartuKeluargaController::class, 'destroyAnggota'])->name('kartu-keluarga.anggota.destroy');

        Route::get('beras', [PembelianBerasController::class, 'index'])->name('beras.index');
        Route::post('beras', [PembelianBerasController::class, 'store'])->name('beras.store');
    });
});

require __DIR__.'/auth.php';
