<?php

use App\Http\Controllers\Admin\ErabiltzaileaController;
use App\Http\Controllers\Admin\EstazioaController;
use App\Http\Controllers\AtariaController;
use App\Http\Controllers\Auth\SaioaController;
use App\Http\Controllers\EgoeraController;
use App\Http\Controllers\EranskinaController;
use App\Http\Controllers\EskariaController;
use App\Http\Controllers\OharraController;
use App\Http\Controllers\PlangintzaController;
use App\Http\Controllers\ProfilaController;
use App\Http\Middleware\AdminBakarrik;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/saioa-hasi', [SaioaController::class, 'create'])->name('saioa.hasi');
    Route::post('/saioa-hasi', [SaioaController::class, 'store'])->middleware('throttle:20,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/saioa-itxi', [SaioaController::class, 'destroy'])->name('saioa.itxi');

    Route::get('/', AtariaController::class)->name('ataria');

    Route::get('/eskariak', [EskariaController::class, 'index'])->name('eskariak.index');
    Route::get('/eskariak/berria', [EskariaController::class, 'create'])->name('eskariak.create');
    Route::post('/eskariak', [EskariaController::class, 'store'])->name('eskariak.store')->middleware('throttle:30,1');
    Route::get('/eskariak/{eskaria}', [EskariaController::class, 'show'])->whereNumber('eskaria')->name('eskariak.show');
    Route::get('/eskariak/{eskaria}/editatu', [EskariaController::class, 'edit'])->whereNumber('eskaria')->name('eskariak.edit');
    Route::put('/eskariak/{eskaria}', [EskariaController::class, 'update'])->whereNumber('eskaria')->name('eskariak.update');
    Route::post('/eskariak/{eskaria}/egoera', [EgoeraController::class, 'egoera'])->whereNumber('eskaria')->name('eskariak.egoera');
    Route::post('/eskariak/{eskaria}/aurrerapena', [EgoeraController::class, 'aurrerapena'])->whereNumber('eskaria')->name('eskariak.aurrerapena');
    Route::post('/eskariak/{eskaria}/oharrak', [OharraController::class, 'store'])->whereNumber('eskaria')->name('eskariak.oharrak')->middleware('throttle:30,1');

    Route::get('/eranskinak/{eranskina}', [EranskinaController::class, 'deskargatu'])->whereNumber('eranskina')->name('eranskinak.deskargatu');
    Route::get('/eranskinak/{eranskina}/aurrebista', [EranskinaController::class, 'aurrebista'])->whereNumber('eranskina')->name('eranskinak.aurrebista');

    Route::get('/plangintza', PlangintzaController::class)->name('plangintza');

    Route::get('/profila', [ProfilaController::class, 'edit'])->name('profila');
    Route::put('/profila/pasahitza', [ProfilaController::class, 'pasahitza'])->name('profila.pasahitza');

    Route::middleware(AdminBakarrik::class)->prefix('admin')->name('admin.')->group(function () {
        Route::resource('erabiltzaileak', ErabiltzaileaController::class)
            ->parameters(['erabiltzaileak' => 'erabiltzailea'])
            ->except(['show', 'destroy']);
        Route::resource('estazioak', EstazioaController::class)
            ->parameters(['estazioak' => 'estazioa'])
            ->only(['index', 'store', 'update', 'destroy']);
    });
});
