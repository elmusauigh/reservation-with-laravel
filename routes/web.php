<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ConfirmationController;
use App\Http\Controllers\JustificatifController;
use App\Http\Controllers\OwnerController;
use App\Http\Controllers\PhotoController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\SalleController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/client');
Route::get('/client', [ClientController::class, 'index'])->name('client');
Route::get('/salles/{salle}/photo', [PhotoController::class, 'show'])->whereNumber('salle')->name('salles.photo');

Route::middleware('guest')->group(function () {
    Route::get('/inscription', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/inscription', [AuthController::class, 'register'])->middleware('throttle:5,15')->name('register.store');
    Route::get('/connexion', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/connexion', [AuthController::class, 'login'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/deconnexion', [AuthController::class, 'logout'])->name('logout');
    Route::get('/disponibilites', [ClientController::class, 'horaires'])->name('disponibilites');
    Route::get('/notifications', [ClientController::class, 'notifications'])->name('notifications.index');
    Route::patch('/notifications/{notification}/lue', [ClientController::class, 'lireNotification'])
        ->whereUuid('notification')->name('notifications.lire');
    Route::post('/reservations', [ReservationController::class, 'enregistrer'])->name('reservations.store');
    Route::put('/reservations/{reservation}', [ReservationController::class, 'enregistrer'])
        ->whereNumber('reservation')->name('reservations.update');
    Route::delete('/reservations/{reservation}', [ReservationController::class, 'annuler'])
        ->whereNumber('reservation')->name('reservations.cancel');
    Route::get('/reservations/{id}/pdf', [ConfirmationController::class, 'download'])
        ->whereNumber('id')->name('reservation.pdf');
    Route::get('/reservations/{id}/document', [ConfirmationController::class, 'download'])
        ->whereNumber('id')->name('reservation.document');
});

Route::middleware(['auth', 'owner'])->group(function () {
    Route::get('/owner', [OwnerController::class, 'index'])->name('owner');
    Route::post('/owner/salles', [SalleController::class, 'enregistrer'])->name('salles.store');
    Route::put('/owner/salles/{salle}', [SalleController::class, 'enregistrer'])->name('salles.update');
    Route::patch('/owner/salles/{salle}/active', [SalleController::class, 'disponibilite'])->name('salles.active');
    Route::post('/owner/salles/{salle}/photo', [PhotoController::class, 'store'])->name('photos.store');
    Route::patch('/owner/reservations/{reservation}', [OwnerController::class, 'decider'])
        ->whereNumber('reservation')->name('reservations.decision');
    Route::get('/owner/reservations/{reservation}/justificatif', [JustificatifController::class, 'show'])
        ->whereNumber('reservation')->name('justificatifs.show');
});
