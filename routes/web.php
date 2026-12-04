<?php

use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminCowController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminGoatController;
use App\Http\Controllers\AdminGoatTagController;
use App\Http\Controllers\AdminHealthRecordController;
use App\Http\Controllers\AdminLivestockTagController;
use App\Http\Controllers\AdminQrCodeController;
use App\Http\Controllers\AdminSettingsController;
use App\Http\Controllers\AdminWeightLogController;
use App\Http\Controllers\PublicCatalogController;
use App\Http\Controllers\PublicGoatController;
use App\Http\Controllers\PublicHomeController;
use App\Http\Controllers\PublicLivestockSearchController;
use App\Http\Controllers\PublicTagController;
use Illuminate\Support\Facades\Route;

Route::get('/', PublicHomeController::class)->name('home');
Route::get('/cari', PublicLivestockSearchController::class)->name('livestock.search');
Route::get('/katalog', [PublicCatalogController::class, 'index'])->name('catalog');
Route::get('/qr/{token}', [PublicTagController::class, 'show'])->name('tags.show');
Route::get('/sapi/{slug}', [PublicCatalogController::class, 'show'])->name('cows.show');
Route::get('/kambing', [PublicGoatController::class, 'index'])->name('goats.index');
Route::get('/kambing/{slug}', [PublicGoatController::class, 'show'])->name('goats.show');

Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [AdminAuthController::class, 'create'])->name('admin.login');
    Route::post('/admin/login', [AdminAuthController::class, 'store'])->middleware('throttle:6,1');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::post('/logout', [AdminAuthController::class, 'destroy'])->name('logout');
    Route::get('/', AdminDashboardController::class)->name('dashboard');
    Route::get('/tags', [AdminLivestockTagController::class, 'index'])->name('tags.index');
    Route::post('/tags', [AdminLivestockTagController::class, 'store'])->name('tags.store');
    Route::get('/goat-tags', [AdminGoatTagController::class, 'index'])->name('goat-tags.index');
    Route::post('/goat-tags', [AdminGoatTagController::class, 'store'])->name('goat-tags.store');
    Route::get('/goat-tags/{tag:code}/qr.svg', [AdminGoatTagController::class, 'svg'])->name('goat-tags.qr.svg');
    Route::get('/goat-tags/{tag:code}/qr.png', [AdminGoatTagController::class, 'png'])->name('goat-tags.qr.png');
    Route::resource('cows', AdminCowController::class)->except(['destroy']);
    Route::resource('goats', AdminGoatController::class)->except(['destroy']);
    Route::patch('/cows/{cow}/sold', [AdminCowController::class, 'markSold'])->name('cows.sold');
    Route::post('/cows/{cow}/bookings', [AdminCowController::class, 'book'])->name('cows.bookings.store');
    Route::patch('/cows/{cow}/bookings/cancel', [AdminCowController::class, 'cancelBooking'])->name('cows.bookings.cancel');
    Route::post('/goats/{goat}/sold', [AdminGoatController::class, 'markSold'])->name('goats.sold');
    Route::post('/goats/{goat}/bookings', [AdminGoatController::class, 'book'])->name('goats.bookings.store');
    Route::patch('/goats/{goat}/bookings/cancel', [AdminGoatController::class, 'cancelBooking'])->name('goats.bookings.cancel');
    Route::post('/goats/{goat}/tag', [AdminGoatController::class, 'assignTag'])->name('goats.tag.assign');
    Route::post('/goats/{goat}/weights', [AdminGoatController::class, 'storeWeight'])->name('goats.weights.store');
    Route::delete('/goats/{goat}/weights/{weightLog}', [AdminGoatController::class, 'destroyWeight'])->name('goats.weights.destroy');
    Route::post('/goats/{goat}/health-records', [AdminGoatController::class, 'storeHealth'])->name('goats.health-records.store');
    Route::delete('/goats/{goat}/health-records/{healthRecord}', [AdminGoatController::class, 'destroyHealth'])->name('goats.health-records.destroy');
    Route::post('/cows/{cow}/tag', [AdminCowController::class, 'assignTag'])->name('cows.tag.assign');
    Route::get('/tags/{tag:code}/qr.svg', [AdminQrCodeController::class, 'svg'])->name('tags.qr.svg');
    Route::get('/tags/{tag:code}/qr.png', [AdminQrCodeController::class, 'png'])->name('tags.qr.png');
    Route::post('/cows/{cow}/weights', [AdminWeightLogController::class, 'store'])->name('cows.weights.store');
    Route::delete('/cows/{cow}/weights/{weightLog}', [AdminWeightLogController::class, 'destroy'])->name('cows.weights.destroy');
    Route::post('/cows/{cow}/health-records', [AdminHealthRecordController::class, 'store'])->name('cows.health-records.store');
    Route::delete('/cows/{cow}/health-records/{healthRecord}', [AdminHealthRecordController::class, 'destroy'])->name('cows.health-records.destroy');
    Route::get('/settings', [AdminSettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [AdminSettingsController::class, 'update'])->name('settings.update');
});
