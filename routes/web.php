<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('dashboard', 'pages::dashboard')->name('dashboard');
    Route::livewire('mahasiswa', 'pages::mahasiswa.index')->name('mahasiswa.index');
    Route::livewire('dosen', 'pages::dosen.index')->name('dosen.index');
    Route::livewire('mata-kuliah', 'pages::matakuliah.index')->name('matakuliah.index');
    Route::livewire('nilai', 'pages::nilai.index')->name('nilai.index');
});

require __DIR__.'/settings.php';
