<?php

use App\Http\Controllers\SwitchLocaleController;
use Illuminate\Support\Facades\Route;

Route::livewire('/', 'pages::home')->name('home');
Route::livewire('/about', 'pages::about')->name('about');
Route::livewire('/solutions', 'pages::solutions.index')->name('solutions.index');
Route::livewire('/solutions/{solution}', 'pages::solutions.show')->name('solutions.show');
Route::livewire('/team', 'pages::team')->name('team');
Route::livewire('/vacancies', 'pages::vacancies')->name('vacancies');
Route::livewire('/certificates', 'pages::certificates')->name('certificates');
Route::livewire('/news', 'pages::news.index')->name('news.index');
Route::livewire('/news/{post}', 'pages::news.show')->name('news.show');
Route::livewire('/contacts', 'pages::contacts')->name('contacts');
Route::livewire('/request-a-quote', 'pages::request-quote')->name('quote');

Route::get('/locale/{locale}', SwitchLocaleController::class)->name('locale.switch');
