<?php

use App\Http\Controllers\SwitchLocaleController;
use Illuminate\Support\Facades\Route;

Route::livewire('/', 'pages::home')->name('home');
Route::livewire('/about', 'pages::about')->name('about');
Route::livewire('/request-a-quote', 'pages::request-quote')->name('quote');

Route::get('/locale/{locale}', SwitchLocaleController::class)->name('locale.switch');
