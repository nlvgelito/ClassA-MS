<?php

use App\Filament\Pages\UnifiedLogin;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->to('/login');
});

Route::get('/login', UnifiedLogin::class)->name('login');

