<?php

use App\Http\Controllers\SwitchLocaleController;
use Illuminate\Support\Facades\Route;

Route::livewire('/', 'pages::home')->name('home');

Route::get('/locale/{locale}', SwitchLocaleController::class)->name('locale.switch');
