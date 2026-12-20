<?php

use App\Http\Controllers\Admin\SkuController;
use Illuminate\Support\Facades\Route;

Route::resource('skus', SkuController::class)->except(['show', 'destroy']);
