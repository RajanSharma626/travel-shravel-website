<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\HotelController;
use App\Http\Controllers\TourController;
use App\Http\Controllers\ActivityController;
use App\Http\Controllers\CarController;

use App\Http\Controllers\HomeController;

Route::get('/', [HomeController::class, 'index']);

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Navbar Placeholder Routes
Route::get('/flights', [HomeController::class, 'index'])->name('flights');
Route::get('/train', function () {
    return view('train');
})->name('train');

Route::post('/train-inquiry', [\App\Http\Controllers\TrainInquiryController::class, 'store'])->name('train.inquiry.store');
Route::get('/bus', function () { return view('bus'); })->name('bus');
Route::post('/bus-inquiry', [\App\Http\Controllers\BusInquiryController::class, 'store'])->name('bus.inquiry.store');
Route::get('/cruise', function () { return view('cruise'); })->name('cruise');
Route::post('/cruise-inquiry', [\App\Http\Controllers\CruiseInquiryController::class, 'store'])->name('cruise.inquiry.store');
Route::get('/insurance', function () { return view('insurance'); })->name('insurance');
Route::post('/insurance-inquiry', [\App\Http\Controllers\InsuranceInquiryController::class, 'store'])->name('insurance.inquiry.store');
Route::get('/visa', function () { return view('visa'); })->name('visa');

Route::get('/forgot-password', function () {
    return view('auth.forgot-password');
})->name('password.request');

Route::post('/forgot-password', function () {
    return back()->with('status', 'We have emailed your password reset link!');
})->name('password.email');

Route::get('/hotel-search-layout', [HotelController::class, 'index']);
Route::get('/hotels', [HotelController::class, 'index'])->name('hotels');
Route::get('/tour', [TourController::class, 'index']);
Route::get('/tours', [TourController::class, 'index'])->name('tours');
Route::get('/activities', [ActivityController::class, 'index'])->name('activities');
Route::get('/cars', [CarController::class, 'index'])->name('cars');

Route::get('/about-us', function () {
    return view('about-us');
})->name('about-us');

Route::get('/contact', function () {
    return view('contact');
})->name('contact');

Route::get('/faqs', function () {
    $faqs = \App\Models\Faq::where('is_active', true)->get();
    return view('faqs', compact('faqs'));
})->name('faqs');

Route::get('/reviews', function () {
    return view('reviews');
})->name('reviews');

Route::get('/tour/{slug}', [TourController::class, 'show'])->name('tour.detail');
Route::post('/booking-otp/send', [\App\Http\Controllers\BookingController::class, 'sendBookingOtp'])->name('booking.otp.send');
Route::post('/booking-otp/resend', [\App\Http\Controllers\BookingController::class, 'resendBookingOtp'])->name('booking.otp.resend');
Route::post('/tour/{slug}/book', [\App\Http\Controllers\BookingController::class, 'bookTour'])->name('tour.book');
Route::post('/tour/{slug}/inquiry', [\App\Http\Controllers\BookingController::class, 'inquiryTour'])->name('tour.inquiry');
Route::post('/tour/{slug}/brochure-lead', [\App\Http\Controllers\TourLeadController::class, 'store'])->name('tour.brochure.lead.store');
Route::post('/tour/{slug}/brochure-lead/resend', [\App\Http\Controllers\TourLeadController::class, 'resend'])->name('tour.brochure.lead.resend');
Route::post('/tour/{slug}/brochure-lead/verify', [\App\Http\Controllers\TourLeadController::class, 'verify'])->name('tour.brochure.lead.verify');
Route::get('/tour/{slug}/brochure-download', [\App\Http\Controllers\TourLeadController::class, 'download'])->name('tour.brochure.download');
Route::get('/hotel/{slug}', [HotelController::class, 'show'])->name('hotel.detail');
Route::post('/hotel/{slug}/book', [\App\Http\Controllers\BookingController::class, 'bookHotel'])->name('hotel.book');
Route::post('/hotel/{slug}/inquiry', [\App\Http\Controllers\BookingController::class, 'inquiryHotel'])->name('hotel.inquiry');
Route::get('/activity/{slug}', [ActivityController::class, 'show'])->name('activity.detail');
Route::get('/car/{slug}', [CarController::class, 'show'])->name('car.detail');

Route::get('/become-local-expert', function () {
    return view('become-local-expert');
})->name('become-local-expert');

Route::get('/privacy-policy', function () {
    return view('privacy-policy');
})->name('privacy-policy');

Route::get('/refund-policy', function () {
    return view('refund-policy');
})->name('refund-policy');

Route::get('/terms-conditions', function () {
    return view('terms-conditions');
})->name('terms-conditions');

use App\Http\Controllers\ProfileController;

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::get('/profile/booking-history', [ProfileController::class, 'bookingHistory'])->name('profile.bookings');
    Route::get('/profile/booking-history/detail', [ProfileController::class, 'bookingDetail'])->name('profile.booking-detail');
    Route::get('/profile/wishlist', [ProfileController::class, 'wishlist'])->name('profile.wishlist');
});

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminHotelController;
use App\Http\Controllers\Admin\AdminTourController;
use App\Http\Controllers\Admin\AdminActivityController;
use App\Http\Controllers\Admin\AdminCarController;
use App\Http\Controllers\Admin\AdminFaqController;
use App\Http\Controllers\Admin\AdminPartnerController;
use App\Http\Controllers\Admin\AdminTrainInquiryController;
use App\Http\Middleware\AdminMiddleware;

$adminPath = env('ADMIN_PATH', 'portal-tsh-78a9c2');

Route::prefix($adminPath)->middleware([AdminMiddleware::class])->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/users', [AdminDashboardController::class, 'users'])->name('users');
    Route::post('/users/{id}/role', [AdminDashboardController::class, 'updateUserType'])->name('users.role');
    Route::post('/users/{id}', [AdminDashboardController::class, 'updateUser'])->name('users.update');
    Route::delete('/users/{id}', [AdminDashboardController::class, 'destroyUser'])->name('users.destroy');

    // Hotel Management & Submenu Routes
    Route::get('/hotels/bookings', [\App\Http\Controllers\Admin\AdminModuleBookingController::class, 'index'])->defaults('module', 'hotels')->name('hotel-bookings.index');
    Route::post('/hotels/bookings', [\App\Http\Controllers\Admin\AdminModuleBookingController::class, 'store'])->defaults('module', 'hotels')->name('hotel-bookings.store');
    Route::patch('/hotels/bookings/{id}/status', [\App\Http\Controllers\Admin\AdminModuleBookingController::class, 'updateStatus'])->defaults('module', 'hotels')->name('hotel-bookings.status');
    Route::delete('/hotels/bookings/{id}', [\App\Http\Controllers\Admin\AdminModuleBookingController::class, 'destroy'])->defaults('module', 'hotels')->name('hotel-bookings.destroy');
    Route::patch('/hotels/leads/{id}/status', [\App\Http\Controllers\Admin\AdminModuleBookingController::class, 'updateInquiryStatus'])->defaults('module', 'hotels')->name('hotel-leads.status');
    Route::delete('/hotels/leads/{id}', [\App\Http\Controllers\Admin\AdminModuleBookingController::class, 'destroyInquiry'])->defaults('module', 'hotels')->name('hotel-leads.destroy');
    Route::get('/hotels/rooms', [\App\Http\Controllers\Admin\AdminMasterDataController::class, 'index'])->defaults('moduleScope', 'hotel_rooms')->name('hotels.rooms');
    Route::get('/hotels/master-db', [\App\Http\Controllers\Admin\AdminMasterDataController::class, 'index'])->defaults('moduleScope', 'hotels')->name('hotels.master-db');
    Route::get('/hotels/settings', [\App\Http\Controllers\Admin\AdminSettingController::class, 'moduleSettings'])->defaults('module', 'hotels')->name('hotels.settings');
    Route::post('/hotels/settings', [\App\Http\Controllers\Admin\AdminSettingController::class, 'updateModuleSettings'])->defaults('module', 'hotels')->name('hotels.settings.update');
    Route::resource('/hotels', AdminHotelController::class);

    // Destinations Management Route (standalone section moved out of Master Data)
    Route::get('/destinations', [\App\Http\Controllers\Admin\AdminMasterDataController::class, 'index'])->defaults('moduleScope', 'destinations')->name('destinations.index');

    // Master Data Management Routes
    Route::get('/master-data', [\App\Http\Controllers\Admin\AdminMasterDataController::class, 'index'])->name('master-data.index');
    Route::get('/master-data/cities', [\App\Http\Controllers\Admin\AdminMasterDataController::class, 'cities'])->name('master-data.cities');
    Route::post('/master-data', [\App\Http\Controllers\Admin\AdminMasterDataController::class, 'store'])->name('master-data.store');
    Route::put('/master-data/{id}', [\App\Http\Controllers\Admin\AdminMasterDataController::class, 'update'])->name('master-data.update');
    Route::delete('/master-data/{id}', [\App\Http\Controllers\Admin\AdminMasterDataController::class, 'destroy'])->name('master-data.destroy');

    Route::get('/settings', [\App\Http\Controllers\Admin\AdminSettingController::class, 'index'])->name('settings');
    Route::post('/settings/profile', [\App\Http\Controllers\Admin\AdminSettingController::class, 'updateProfile'])->name('settings.profile');
    Route::post('/settings/site', [\App\Http\Controllers\Admin\AdminSettingController::class, 'updateSiteSettings'])->name('settings.site');

    // Tour Management & Submenu Routes
    Route::get('/tours/bookings', [\App\Http\Controllers\Admin\AdminModuleBookingController::class, 'index'])->defaults('module', 'tours')->name('tour-bookings.index');
    Route::post('/tours/bookings', [\App\Http\Controllers\Admin\AdminModuleBookingController::class, 'store'])->defaults('module', 'tours')->name('tour-bookings.store');
    Route::patch('/tours/bookings/{id}/status', [\App\Http\Controllers\Admin\AdminModuleBookingController::class, 'updateStatus'])->defaults('module', 'tours')->name('tour-bookings.status');
    Route::delete('/tours/bookings/{id}', [\App\Http\Controllers\Admin\AdminModuleBookingController::class, 'destroy'])->defaults('module', 'tours')->name('tour-bookings.destroy');
    Route::patch('/tours/leads/{id}/status', [\App\Http\Controllers\Admin\AdminModuleBookingController::class, 'updateInquiryStatus'])->defaults('module', 'tours')->name('tour-inquiries.status');
    Route::delete('/tours/leads/{id}', [\App\Http\Controllers\Admin\AdminModuleBookingController::class, 'destroyInquiry'])->defaults('module', 'tours')->name('tour-inquiries.destroy');
    Route::get('/tours/master-db', [\App\Http\Controllers\Admin\AdminMasterDataController::class, 'index'])->defaults('moduleScope', 'tours')->name('tours.master-db');
    Route::get('/tours/settings', [\App\Http\Controllers\Admin\AdminSettingController::class, 'moduleSettings'])->defaults('module', 'tours')->name('tours.settings');
    Route::post('/tours/settings', [\App\Http\Controllers\Admin\AdminSettingController::class, 'updateModuleSettings'])->defaults('module', 'tours')->name('tours.settings.update');
    Route::get('/tours/server-images', [AdminTourController::class, 'serverImages'])->name('tours.server-images');
    Route::post('/tours/resolve-map', [AdminTourController::class, 'resolveMapUrl'])->name('tours.resolve-map');
    Route::resource('/tours', AdminTourController::class);
    Route::resource('/tour-leads', \App\Http\Controllers\Admin\AdminTourLeadController::class)->only(['index', 'destroy']);

    // Activity Management Routes
    Route::resource('/activities', AdminActivityController::class);

    // Car Management Routes
    Route::resource('/cars', AdminCarController::class);

    // FAQ Management Routes
    Route::resource('/faqs', AdminFaqController::class);

    // Partner Management Routes
    Route::resource('/partners', AdminPartnerController::class);

    // Train Inquiry Management Routes
    Route::resource('/train-inquiries', AdminTrainInquiryController::class)->only(['index', 'destroy']);

    // Bus Inquiry Management Routes
    Route::resource('/bus-inquiries', \App\Http\Controllers\Admin\AdminBusInquiryController::class)->only(['index', 'destroy']);

    // Cruise Inquiry Management Routes
    Route::resource('/cruise-inquiries', \App\Http\Controllers\Admin\AdminCruiseInquiryController::class)->only(['index', 'destroy']);

    // Insurance Inquiry Management Routes
    Route::resource('/insurance-inquiries', \App\Http\Controllers\Admin\AdminInsuranceInquiryController::class)->only(['index', 'destroy']);
});

