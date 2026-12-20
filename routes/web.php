<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\ContactMessageController;
use App\Http\Controllers\FacilityManagementController;
use App\Http\Controllers\FrequentlyAskedQuestionController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MidtransNotificationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\OwnerDashboardController;
use App\Http\Controllers\OwnerProfileController;
use App\Http\Controllers\OwnerStorefrontController;
use App\Http\Controllers\PrincipleController;
use App\Http\Controllers\PrivacyPolicyController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\RoomManagementController;
use App\Http\Controllers\RoomReviewController;
use App\Http\Controllers\TermsConditionController;
use App\Http\Controllers\TestimonialController;
use App\Http\Controllers\WhyChooseUsController;
use App\Http\Controllers\WithdrawalController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/rooms', [RoomController::class, 'index'])->name('rooms.index');
Route::get('/rooms/detail/{slug}', [RoomController::class, 'show'])->name('rooms.show');
Route::get('/pemilik/{ownerProfile:slug}', [OwnerStorefrontController::class, 'show'])->name('owners.show');
Route::post('/pemilik/{ownerProfile:slug}/messages', [ContactMessageController::class, 'storeForOwner'])->name('messages.owner.store');
Route::post('/rooms/{room}/messages', [ContactMessageController::class, 'storeForRoom'])->name('messages.room.store');
Route::post('/rooms/{room}/reviews', [RoomReviewController::class, 'store'])
    ->middleware('auth')
    ->name('rooms.reviews.store');
Route::post('/midtrans/notifications', MidtransNotificationController::class)->name('midtrans.notifications');
Route::get('/about', [HomeController::class, 'about'])->name('about');
Route::get('/contact', [HomeController::class, 'contact'])->name('contact');

Route::get('/login', [AuthController::class, 'login'])->name('login');
Route::get('/register', [AuthController::class, 'register'])->name('register');
Route::post('/login', [AuthController::class, 'authenticate'])->name('auth');
Route::post('/register', [AuthController::class, 'store'])->name('register.store');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/terms-and-conditions', [TermsConditionController::class, 'show'])->name('terms.show');
Route::get('/privacy-policy', [PrivacyPolicyController::class, 'show'])->name('privacy.show');
Route::middleware('auth')->group(function () {
    Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.customer.store');
    Route::get('/my/bookings', [BookingController::class, 'mine'])->name('bookings.mine');
    Route::post('/my/bookings/{booking}/checkout', [PaymentController::class, 'retry'])->name('bookings.checkout');
});
Route::post('/messages', [ContactMessageController::class, 'store'])->name('messages.customer.store');

Route::middleware(['check.auth', 'check.role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'index'])->name('dashboard');

    Route::controller(ProfileController::class)->prefix('profile')->name('profile.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::put('/update', 'update')->name('update');
    });

    Route::controller(ContactController::class)->prefix('contact')->name('contact.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::put('/update', 'update')->name('update');
    });

    Route::controller(RoomManagementController::class)->prefix('rooms')->name('rooms.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/edit/{id}', 'edit')->name('edit');
        Route::put('/{id}', 'update')->name('update');
        Route::delete('/{id}', 'destroy')->name('destroy');
        Route::patch('/{id}/verify', 'verify')->name('verify');
    });

    Route::resource('facilities', FacilityManagementController::class)->except(['show']);
    Route::resource('bookings', BookingController::class);
    Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::get('/withdrawals', [WithdrawalController::class, 'index'])->name('withdrawals.index');
    Route::patch('/withdrawals/{withdrawal}', [WithdrawalController::class, 'update'])->name('withdrawals.update');
    Route::resource('messages', ContactMessageController::class)->parameters(['messages' => 'contactMessage']);
    Route::resource('faq', FrequentlyAskedQuestionController::class);
    Route::resource('principle', PrincipleController::class);
    Route::resource('privacy', PrivacyPolicyController::class);
    Route::resource('terms', TermsConditionController::class);
    Route::resource('testimonial', TestimonialController::class);
    Route::resource('why', WhyChooseUsController::class);
});

Route::middleware(['auth', 'check.role:owner'])->prefix('owner')->name('owner.')->group(function () {
    Route::get('/dashboard', [OwnerDashboardController::class, 'index'])->name('dashboard');
    Route::get('/profile', [OwnerProfileController::class, 'index'])->name('profile.edit');
    Route::put('/profile', [OwnerProfileController::class, 'update'])->name('profile.update');
    Route::get('/messages', [ContactMessageController::class, 'ownerIndex'])->name('messages.index');
    Route::get('/messages/{contactMessage}', [ContactMessageController::class, 'ownerShow'])->name('messages.show');
    Route::delete('/messages/{contactMessage}', [ContactMessageController::class, 'ownerDestroy'])->name('messages.destroy');
    Route::get('/rooms', [RoomManagementController::class, 'index'])->name('rooms.index');
    Route::get('/rooms/create', [RoomManagementController::class, 'create'])->name('rooms.create');
    Route::post('/rooms', [RoomManagementController::class, 'store'])->name('rooms.store');
    Route::get('/rooms/{id}/edit', [RoomManagementController::class, 'edit'])->name('rooms.edit');
    Route::put('/rooms/{id}', [RoomManagementController::class, 'update'])->name('rooms.update');
    Route::delete('/rooms/{id}', [RoomManagementController::class, 'destroy'])->name('rooms.destroy');
    Route::get('/bookings', [BookingController::class, 'ownerIndex'])->name('bookings.index');
    Route::resource('facilities', FacilityManagementController::class)->except(['show']);
    Route::get('/withdrawals', [WithdrawalController::class, 'ownerIndex'])->name('withdrawals.index');
    Route::post('/withdrawals', [WithdrawalController::class, 'store'])->name('withdrawals.store');
});
