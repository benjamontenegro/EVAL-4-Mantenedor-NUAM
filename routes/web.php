<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\QualificationController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route('calificaciones.index') : redirect()->route('login'));
Route::middleware('guest')->group(function () {
    Route::get('/ingresar', [AuthController::class, 'create'])->name('login');
    Route::post('/ingresar', [AuthController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
});
Route::post('/salir', [AuthController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'active.user'])->group(function () {
    Route::get('/calificaciones', [QualificationController::class, 'index'])->middleware('permission:qualification.read')->name('calificaciones.index');
    Route::get('/calificaciones/nueva', [QualificationController::class, 'create'])->middleware('permission:qualification.write')->name('calificaciones.create');
    Route::post('/calificaciones/previsualizar', [QualificationController::class, 'preview'])->middleware('permission:qualification.write')->name('calificaciones.preview');
    Route::post('/calificaciones', [QualificationController::class, 'store'])->middleware('permission:qualification.write')->name('calificaciones.store');
    Route::get('/calificaciones/{id}', [QualificationController::class, 'show'])->whereNumber('id')->middleware('permission:qualification.read')->name('calificaciones.show');
    Route::get('/calificaciones/{id}/editar', [QualificationController::class, 'edit'])->whereNumber('id')->middleware('permission:qualification.write')->name('calificaciones.edit');
    Route::delete('/calificaciones/{id}', [QualificationController::class, 'destroy'])->whereNumber('id')->middleware('permission:qualification.delete')->name('calificaciones.destroy');

    Route::get('/cargas', [ImportController::class, 'create'])->middleware('permission:import.write')->name('imports.create');
    Route::get('/cargas/plantilla', [ImportController::class, 'template'])->middleware('permission:import.write')->name('imports.template');
    Route::post('/cargas/previsualizar', [ImportController::class, 'upload'])->middleware('permission:import.write')->name('imports.upload');
    Route::post('/cargas/{id}/confirmar', [ImportController::class, 'confirm'])->whereNumber('id')->middleware('permission:import.write')->name('imports.confirm');
    Route::get('/cargas/{id}', [ImportController::class, 'show'])->whereNumber('id')->middleware('permission:import.write')->name('imports.show');

    Route::get('/auditoria', [AuditController::class, 'index'])->middleware('permission:audit.read')->name('audit.index');
    Route::get('/usuarios', [UserController::class, 'index'])->middleware('permission:users.manage')->name('users.index');
    Route::get('/usuarios/nuevo', [UserController::class, 'create'])->middleware('permission:users.manage')->name('users.create');
    Route::post('/usuarios', [UserController::class, 'store'])->middleware('permission:users.manage')->name('users.store');
    Route::patch('/usuarios/{id}/estado', [UserController::class, 'toggle'])->whereNumber('id')->middleware('permission:users.manage')->name('users.toggle');
});
