<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\TrashController;

Route::get('/', [TrashController::class, 'showForm'])->name('trash.form');
Route::post('/predict', [TrashController::class, 'predict'])->name('trash.predict');
