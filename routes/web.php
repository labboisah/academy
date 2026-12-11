<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'public.home')->name('home');
Route::view('/programmes', 'public.programmes')->name('programmes.index');
Route::view('/login', 'auth.login')->name('login');
Route::get('/up', fn () => response()->json([
    'status' => 'ok',
    'service' => config('app.name'),
    'timestamp' => now()->toIso8601String(),
]))->name('health');

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::view('/', 'dashboard.placeholder')->name('dashboard');
});

Route::middleware('auth')->prefix('instructor')->name('instructor.')->group(function () {
    Route::view('/', 'dashboard.placeholder')->name('dashboard');
});

Route::middleware('auth')->prefix('student')->name('student.')->group(function () {
    Route::view('/', 'dashboard.placeholder')->name('dashboard');
});
