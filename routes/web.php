<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PushController;


Route::get('/push', function () {
    return view('home');
})->middleware('auth')->name('home.view');

Route::middleware(['auth'])->group(function () {
    Route::post('/push/subscribe', [App\Http\Controllers\PushController::class, 'store'])->name('push.store');
    Route::post('/push/send', [App\Http\Controllers\PushController::class, 'send'])->name('push.send');
});
Route::get('/', function () {
    return view('welcome');
});



Auth::routes();

Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');
