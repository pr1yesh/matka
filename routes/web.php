<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('dashboard', 'dashboard.index')->name('dashboard');
    Route::livewire('games', 'games.index')->name('games.index');
    Route::livewire('markets', 'markets.index')->name('markets.index');
    Route::livewire('wallet', 'wallet.index')->middleware('throttle:wallet')->name('wallet.index');
    Route::livewire('wallet/transactions', 'wallet.transactions')->name('wallet.transactions');
    Route::livewire('bids/place', 'bids.place')->middleware('throttle:bids')->name('bids.place');
    Route::livewire('bids', 'bids.index')->name('bids.index');
    Route::livewire('results', 'results.index')->name('results.index');
    Route::livewire('reports', 'reports.index')->name('reports.index');
    Route::livewire('admin/users', 'admin.users')->name('admin.users');
});

require __DIR__.'/settings.php';
