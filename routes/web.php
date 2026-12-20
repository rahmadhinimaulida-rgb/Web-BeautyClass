<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InstructorController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PublicController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/kelas', [PublicController::class, 'classes'])->name('classes.index');
Route::get('/kelas/{courseClass:slug}', [PublicController::class, 'show'])->name('classes.show');
Route::view('/tentang-kami', 'about')->name('about');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/kelas/{courseClass:slug}/daftar', [PublicController::class, 'register'])
        ->middleware('role:student')->name('classes.register');
    Route::get('/materi/{material}', [MaterialController::class, 'show'])->name('materials.show');
    Route::get('/materi/{material}/file', [MaterialController::class, 'download'])->name('materials.download');
    Route::get('/kelas/{courseClass:slug}/pembayaran', [PaymentController::class, 'show'])
        ->middleware('role:student')->name('payments.show');
    Route::post('/kelas/{courseClass:slug}/pembayaran/bukti', [PaymentController::class, 'submitProof'])
        ->middleware('role:student')->name('payments.proof.store');
});

Route::prefix('instruktur')->name('instructor.')->middleware(['auth', 'role:instructor'])->group(function () {
    Route::post('/materi', [InstructorController::class, 'storeMaterial'])->name('materials.store');
    Route::delete('/materi/{material}', [InstructorController::class, 'destroyMaterial'])->name('materials.destroy');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/', fn () => redirect()->route('admin.resource', 'classes'))->name('index');
    Route::get('/pendaftaran/{registration}/bukti', [PaymentController::class, 'downloadProof'])
        ->name('registrations.proof');
    Route::get('/{resource}', [AdminController::class, 'index'])->name('resource');
    Route::post('/{resource}', [AdminController::class, 'store'])->name('store');
    Route::put('/{resource}/{id}', [AdminController::class, 'update'])->name('update');
    Route::delete('/{resource}/{id}', [AdminController::class, 'destroy'])->name('destroy');
});
