<?php

use App\Http\Controllers\RobotsController;
use App\Http\Controllers\SitemapController;
use App\Models\Setting;
use App\Support\Localization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;

Localization::routes(function (): void {
    Route::livewire('/', 'pages::home')->name('home');
    Route::livewire('/about', 'pages::about')->name('about');
    Route::livewire('/solutions', 'pages::solutions.index')->name('solutions.index');
    Route::livewire('/solutions/{solution}', 'pages::solutions.show')->name('solutions.show');
    Route::livewire('/team', 'pages::team')->name('team');
    Route::get('/vacancies', fn (): RedirectResponse => redirect()->away(Setting::vacanciesUrl()))->name('vacancies');
    Route::livewire('/certificates', 'pages::certificates')->name('certificates');
    Route::livewire('/news', 'pages::news.index')->name('news.index');
    Route::livewire('/news/{post}', 'pages::news.show')->name('news.show');
    Route::livewire('/contacts', 'pages::contacts')->name('contacts');
    Route::livewire('/request-a-quote', 'pages::request-quote')->name('quote');
    Route::livewire('/privacy', 'pages::legal')->defaults('document', 'privacy')->name('privacy');
    Route::livewire('/terms', 'pages::legal')->defaults('document', 'terms')->name('terms');
});

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/robots.txt', RobotsController::class)->name('robots');
