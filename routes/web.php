<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FormatterController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

#только для авторизованных пользователей
Route::middleware('auth')->group(function () {
    Route::get('/formatter', [FormatterController::class, 'fileformatter'])->name('formatter');
    Route::post('/api/upload', [FormatterController::class, 'upload'])->name('api.upload');
    Route::get('/api/projects', [FormatterController::class, 'getProjects'])->name('api.projects');
    Route::get('/projects/{project}/download', [FormatterController::class, 'download'])->name('project.download');

    #роуты breeze
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__ . '/auth.php';
