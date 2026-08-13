<?php

use App\Livewire\Absences\Index as AbsencesIndex;
use App\Livewire\Employees\Form as EmployeeForm;
use App\Livewire\Employees\Index as EmployeesIndex;
use App\Livewire\Employees\Show as EmployeeShow;
use App\Livewire\Holidays\Index as HolidaysIndex;
use App\Livewire\Laboratories\Form as LaboratoryForm;
use App\Livewire\Laboratories\Index as LaboratoriesIndex;
use App\Livewire\Laboratories\Show as LaboratoryShow;
use App\Livewire\Positions\Form as PositionForm;
use App\Livewire\Positions\Index as PositionsIndex;
use App\Livewire\Positions\Show as PositionShow;
use App\Livewire\Profiles\Index as ProfilesIndex;
use App\Livewire\Skills\Index as SkillsIndex;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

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

    Route::get('profiles', ProfilesIndex::class)->name('profiles.index');

    Route::get('skills', SkillsIndex::class)->name('skills.index');

    Route::get('absences', AbsencesIndex::class)->name('absences.index');

    Route::get('positions', PositionsIndex::class)->name('positions.index');
    Route::get('positions/create', PositionForm::class)->name('positions.create');
    Route::get('positions/{position}/edit', PositionForm::class)->name('positions.edit');
    Route::get('positions/{position}', PositionShow::class)->name('positions.show');

    Route::get('employees', EmployeesIndex::class)->name('employees.index');
    Route::get('employees/create', EmployeeForm::class)->name('employees.create');
    Route::get('employees/{employee}/edit', EmployeeForm::class)->name('employees.edit');
    Route::get('employees/{employee}', EmployeeShow::class)->name('employees.show');
});

require __DIR__.'/auth.php';
