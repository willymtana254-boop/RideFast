<?php

use App\Livewire\Admin\Reviews as AdminReviews;
use App\Livewire\Admin\Riders as AdminRiders;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Dashboard;
use App\Livewire\Directory;
use App\Livewire\Rate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', Directory::class)->name('home');
Route::get('/rate/{token}', Rate::class)->name('rate');

Route::middleware('guest')->group(function () {
    Route::get('/login', Login::class)->name('login');
    Route::get('/register', Register::class)->name('register');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', Dashboard::class)->name('dashboard');
    Route::post('/logout', function () {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();
        return redirect()->route('home');
    })->name('logout');
});

Route::middleware(['auth', 'can:admin'])->group(function () {
    Route::get('/admin/riders', AdminRiders::class)->name('admin.riders');
    Route::get('/admin/reviews', AdminReviews::class)->name('admin.reviews');
});
