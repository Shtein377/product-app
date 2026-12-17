<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\ChildAvatarController;
use App\Http\Controllers\ChildPhotoController;
use App\Http\Controllers\ChildMedicalRecordAttachmentController;
use App\Http\Controllers\ChildJournalPhotoController;
use App\Http\Controllers\ChildVaccinationAttachmentController;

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

Route::livewire('/children/{child}/health', 'pages::children.health')
    ->middleware('auth')
    ->name('children.health');

Route::livewire('/children/{child}/health/sleep', 'pages::children.health.sleep')
    ->middleware('auth')
    ->name('children.health.sleep');

Route::livewire('/children/{child}/health/feeding', 'pages::children.health.feeding')
    ->middleware('auth')
    ->name('children.health.feeding');

Route::livewire('/children/{child}/health/medical-records', 'pages::children.health.medical-records')
    ->middleware('auth')
    ->name('children.health.medical-records');

Route::get(
    '/children/{child}/health/medical-records/{record}/attachments/{attachment}',
    [ChildMedicalRecordAttachmentController::class, 'show']
)
    ->middleware('auth')
    ->name('children.health.medical-records.attachments.show');

Route::livewire('/children/{child}/health/vaccinations', 'pages::children.health.vaccinations')
    ->middleware('auth')
    ->name('children.health.vaccinations');

Route::get(
    '/children/{child}/health/vaccinations/{vaccination}/attachments/{attachment}',
    [ChildVaccinationAttachmentController::class, 'show']
)
    ->middleware('auth')
    ->name('children.health.vaccinations.attachments.show');

Route::livewire('/children/{child}/growth', 'pages::children.growth')
    ->middleware('auth')
    ->name('children.growth');

Route::livewire('/children/{child}/journal', 'pages::children.journal')
    ->middleware('auth')
    ->name('children.journal');

Route::livewire('/children/{child}/edit', 'pages::children.edit')
    ->middleware('auth')
    ->name('children.edit');

Route::get('/children/{child}/avatar', [ChildAvatarController::class, 'show'])
    ->middleware('auth')
    ->name('children.avatar');


Route::livewire('/settings', 'pages::settings')
    ->middleware('auth')
    ->name('settings');

Route::livewire('/children/{child}/photos', 'pages::children.photos')
    ->middleware('auth')
    ->name('children.photos');

Route::get(
    '/children/{child}/photos/{photo}',
    [ChildPhotoController::class, 'show']
)
    ->middleware('auth')
    ->name('children.photos.image');

Route::get(
    '/children/{child}/journal/{entry}/photos/{photo}',
    [ChildJournalPhotoController::class, 'show']
)->middleware('auth')->name('children.journal.photos.image');

// Выход
Route::post('/logout', [LogoutController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');
