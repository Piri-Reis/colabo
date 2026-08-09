<?php

use App\Livewire\Holidays\Index as HolidaysIndex;
use App\Livewire\Laboratories\Form as LaboratoryForm;
use App\Livewire\Laboratories\Index as LaboratoriesIndex;
use App\Livewire\Laboratories\Show as LaboratoryShow;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('laboratories', LaboratoriesIndex::class)->name('laboratories.index');
    Route::get('laboratories/create', LaboratoryForm::class)->name('laboratories.create');
    Route::get('laboratories/{laboratory}/edit', LaboratoryForm::class)->name('laboratories.edit');
    Route::get('laboratories/{laboratory}', LaboratoryShow::class)->name('laboratories.show');

    Route::get('holidays', HolidaysIndex::class)->name('holidays.index');
});

require __DIR__.'/auth.php';
