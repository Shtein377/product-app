<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LogoutController;


// Route::get('/', function () {
//     return view('welcome');
// });

Route::livewire('/', 'pages::home')
    ->name('home');

// Вход
Route::livewire('/login', 'pages::auth.login')
    ->name('login');
// Регистрация
Route::livewire('/register', 'pages::auth.register')
    ->name('register');

Route::livewire('/forgot-password', 'pages::auth.forgot-password')
    ->middleware('guest')
    ->name('password.request');

Route::livewire('/reset-password/{token}', 'pages::auth.reset-password')
    ->middleware('guest')
    ->name('password.reset');

// Личный кабинет — только для авторизованных
Route::livewire('/dashboard', 'pages::dashboard')
    ->middleware('auth')
    ->name('dashboard');

Route::livewire('/children', 'pages::children.index')
    ->middleware('auth')
    ->name('children.index');

Route::livewire('/children/create', 'pages::children.create')
    ->middleware('auth')
    ->name('children.create');

Route::livewire('/children/{child}', 'pages::children.show')
    ->middleware('auth')
    ->name('children.show');

Route::livewire('/children/{child}/growth', 'pages::children.growth')
    ->middleware('auth')
    ->name('children.growth');

Route::livewire('/children/{child}/edit', 'pages::children.edit')
    ->middleware('auth')
    ->name('children.edit');


Route::livewire('/settings', 'pages::settings')
    ->middleware('auth')
    ->name('settings');

// Выход
Route::post('/logout', [LogoutController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');
