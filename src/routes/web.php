<?php

use App\Http\Middleware\EnsureVerifiedForHomeActions;
use App\Http\Middleware\ServeLandingToGuests;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// A raiz mostra a landing pública para visitantes (com cadastro em destaque) e
// o timer para usuários verificados. `EnsureVerifiedForHomeActions` entra na
// lista persistente do Livewire em AppServiceProvider para barrar snapshots
// antigos de usuários não verificados sem bloquear o cadastro guest.
Route::view('/', 'home')
    ->middleware([ServeLandingToGuests::class, EnsureVerifiedForHomeActions::class])
    ->name('home');

// Usuários existentes entram por aqui; o cadastro fica na landing (`/#criar-conta`).
Route::view('/login', 'login')->middleware('guest')->name('login');

Route::get('/register', function () {
    return redirect(url('/').'#criar-conta');
})->middleware('guest')->name('register');

Route::view('/forgot-password', 'forgot-password')
    ->middleware('guest')
    ->name('password.request');

Route::view('/reset-password/{token}', 'reset-password')
    ->middleware('guest')
    ->name('password.reset');

Route::post('/logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect('/login');
})->middleware('auth')->name('logout');

Route::get('/email/verify', function () {
    return view('verify-email');
})->middleware('auth')->name('verification.notice');

Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
    $request->fulfill();

    return redirect('/')->with('notice', 'E-mail confirmado! Bem-vindo ao Animedoro.');
})->middleware(['auth', 'signed'])->name('verification.verify');

Route::post('/email/verification-notification', function () {
    request()->user()->sendEmailVerificationNotification();

    return back()->with('notice', 'Link de confirmação reenviado — confere seu e-mail.');
})->middleware(['auth', 'throttle:6,1'])->name('verification.send');

// O perfil fica acessível sem `verified`: se o usuário digitou o e-mail errado,
// ele precisa conseguir corrigir o endereço e reenviar a confirmação.
Route::view('/perfil', 'profile')->middleware('auth')->name('profile');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('/animes', 'animes');
    Route::view('/dashboard', 'dashboard');
    Route::view('/ranking', 'ranking');
});
