<?php

use App\Enums\School;
use App\Http\Controllers\AudiencePageController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\LocalLoginController;
use App\Http\Controllers\RecordLinkClickController;
use App\Livewire\Admin;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::view('/', 'pages.home')->name('home');

// The four intranet pages, at the same URLs as the WordPress site: /senior/staff, /prep/pupils, ...
Route::get('{school}/{group}', AudiencePageController::class)
    ->whereIn('school', array_column(School::cases(), 'value'))
    ->whereIn('group', ['staff', 'pupils'])
    ->name('audience');

Route::post('links/{link}/click', RecordLinkClickController::class)
    ->middleware('throttle:clicks')
    ->name('links.click');

// Authentication (Google Workspace SSO)
Route::view('login', 'auth.login')->middleware('guest')->name('login');
Route::prefix('auth')->group(function () {
    Route::get('google', [GoogleController::class, 'redirect'])->name('auth.google');
    Route::get('google/callback', [GoogleController::class, 'callback'])->name('auth.google.callback');

    if (app()->isLocal()) {
        Route::post('local', LocalLoginController::class)->name('auth.local');
    }
});
Route::post('logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect()->route('home');
})->middleware('auth')->name('logout');

// Admin
Route::prefix('admin')->middleware(['auth', 'can:access-admin'])->name('admin.')->group(function () {
    Route::livewire('/', Admin\Dashboard::class)->name('dashboard');
    Route::livewire('links', Admin\Links\Index::class)->name('links.index');
    Route::livewire('links/create', Admin\Links\Form::class)->name('links.create');
    Route::livewire('links/{link}/edit', Admin\Links\Form::class)->name('links.edit');
    Route::livewire('pages/{audience}', Admin\PageOrder::class)->name('pages.order');
    Route::livewire('statistics', Admin\Statistics::class)->name('statistics');
    Route::livewire('users', Admin\Users::class)->middleware('can:manage-users')->name('users');
});
