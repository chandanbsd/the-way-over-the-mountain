<?php

use App\Http\Controllers\ProfilePhotoController;
use App\Livewire\Manage\Approvals;
use App\Livewire\Manage\Group;
use App\Livewire\Manage\Members;
use App\Livewire\Pages\About;
use App\Livewire\Pages\Account;
use App\Livewire\Pages\ChangePassword;
use App\Livewire\Pages\MyHikes;
use App\Livewire\Pages\Register;
use App\Livewire\Pages\UpcomingHikes;
use Illuminate\Support\Facades\Route;

Route::livewire('/', UpcomingHikes::class)->name('home');
Route::livewire('/my-hikes', MyHikes::class)->name('my-hikes');
Route::livewire('/about', About::class)->name('about');

// A visual review surface for the design system. Hidden everywhere but local development.
Route::get('/design', function () {
    abort_unless(app()->environment('local'), 404);

    return view('design');
});

// Profile photos are private; this route checks the policy for every request.
Route::get('/photos/{user}', ProfilePhotoController::class)->name('profile-photos.show');

Route::livewire('/register', Register::class)->name('register');

Route::middleware('auth')->group(function () {
    Route::livewire('/account', Account::class)->name('account');
    Route::livewire('/account/password', ChangePassword::class)->name('account.password');
});

Route::middleware(['auth', 'can:access-manage'])->prefix('manage')->name('manage.')->group(function () {
    Route::livewire('/approvals', Approvals::class)->name('approvals');
});

Route::middleware(['auth', 'can:edit-group'])->prefix('manage')->name('manage.')->group(function () {
    Route::livewire('/members', Members::class)->name('members');
    Route::livewire('/group', Group::class)->name('group');
});
