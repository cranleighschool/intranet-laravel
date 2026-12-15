<?php

use App\Enums\School;
use App\Http\Controllers\AudiencePageController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\LocalLoginController;
use App\Http\Controllers\RecordLinkClickController;
use App\Http\Controllers\SubPageController;
use App\Livewire\Admin;
use App\Models\SubPage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::view('/', 'pages.home')->name('home');

// The four intranet pages, at the same URLs as the WordPress site: /senior/staff, /prep/pupils, ...
Route::get('{school}/{group}', AudiencePageController::class)
    ->whereIn('school', array_column(School::cases(), 'value'))
    ->whereIn('group', ['staff', 'pupils'])
    ->name('audience');

Route::view('privacy', 'pages.privacy')->name('privacy');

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
    Route::livewire('system', Admin\System::class)->middleware('can:manage-system')->name('system');
    Route::livewire('sub-pages', Admin\SubPages\Index::class)->name('sub-pages.index');
    Route::livewire('sub-pages/create', Admin\SubPages\Form::class)->name('sub-pages.create');
    Route::livewire('sub-pages/{subPage}/edit', Admin\SubPages\Form::class)->name('sub-pages.edit');
    Route::livewire('sub-pages/{subPage}/order', Admin\PageOrder::class)->name('sub-pages.order');
});

// Old WordPress addresses that a sub-page's own address can't match, so bookmarks still work.
Route::redirect('senior/staff/staff-information-hub', '/staff-information-hub', 301);
Route::redirect('safeguarding-video', '/safeguarding-videos', 301);

// Sub-pages, at the top level like the WordPress pages they replace (/e-safety-resources).
// Registered last so they never shadow the routes above.
Route::get('{subPage:slug}', SubPageController::class)
    ->where('subPage', '(?!('.implode('|', SubPage::RESERVED_SLUGS).')$)[a-z0-9]+(-[a-z0-9]+)*')
    ->name('sub-page');
