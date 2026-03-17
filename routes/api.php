<?php

use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\BookingController;
use App\Http\Controllers\API\CarController;
use App\Http\Controllers\API\LocationController;
use App\Http\Controllers\API\PaymentController;
use App\Http\Controllers\API\PromotionController;
use App\Http\Controllers\API\ReviewController;
use App\Http\Controllers\API\Admin\AdminBookingController;
use App\Http\Controllers\API\Admin\AdminCarController;
use App\Http\Controllers\API\Admin\AdminDashboardController;
use App\Http\Controllers\API\Admin\AdminLocationController;
use App\Http\Controllers\API\Admin\AdminPaymentController;
use App\Http\Controllers\API\Admin\AdminPromotionController;
use App\Http\Controllers\API\Admin\AdminReportController;
use App\Http\Controllers\API\Admin\AdminReviewController;
use App\Http\Controllers\API\Admin\AdminSettingController;
use App\Http\Controllers\API\Admin\AdminUserController;
use App\Http\Controllers\API\Admin\AdminFacilityController;
use App\Http\Controllers\API\Admin\AdminBankAccountController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - Car Rental System
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    // =============================================
    // PUBLIC ROUTES (no auth required)
    // =============================================

    // Auth
    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login',    [AuthController::class, 'login']);
    });

    // Cars
    Route::prefix('cars')->group(function () {
        Route::get('/',                          [CarController::class, 'index']);
        Route::post('/check-availability',       [CarController::class, 'checkMultipleAvailability']);
        Route::get('/{id}',                      [CarController::class, 'show']);
        Route::get('/{id}/availability',         [CarController::class, 'checkAvailability']);
        Route::get('/{id}/unavailable-dates',    [CarController::class, 'getUnavailableDates']);
        Route::get('/{carId}/reviews',           [ReviewController::class, 'getCarReviews']);
    });

    // Facilities
    Route::get('/facilities', [CarController::class, 'getFacilities']);

    // Locations
    Route::get('/locations',      [LocationController::class, 'index']);
    Route::get('/locations/{id}', [LocationController::class, 'show']);

    // Promotions
    Route::post('/promotions/validate', [PromotionController::class, 'validatePromoCode']);

    // Guest Booking
    Route::post('/bookings/guest',                    [BookingController::class, 'createGuestBooking']);
    Route::get('/bookings/track/{bookingNumber}',     [BookingController::class, 'trackBooking']);

    // Guest Payment (no auth required for guest bookings)
    Route::post('/payments/guest',                    [PaymentController::class, 'createGuestPayment']);
    Route::post('/payments/guest/{id}/upload-proof',  [PaymentController::class, 'uploadGuestProof']);

    // Reviews (public read)
    Route::get('/reviews', [ReviewController::class, 'index']);

    // Public Settings
    Route::get('/settings/public', [AdminSettingController::class, 'getPublicSettings']);

    // Public Bank Accounts
    Route::get('/bank-accounts', [AdminBankAccountController::class, 'getActive']);

    // =============================================
    // AUTHENTICATED ROUTES
    // =============================================
    Route::middleware('auth:sanctum')->group(function () {

        // Auth
        Route::prefix('auth')->group(function () {
            Route::post('/logout',          [AuthController::class, 'logout']);
            Route::get('/me',               [AuthController::class, 'me']);
            Route::put('/profile',          [AuthController::class, 'updateProfile']);
            Route::post('/change-password', [AuthController::class, 'changePassword']);
        });

        // Bookings
        Route::prefix('bookings')->group(function () {
            Route::get('/my-bookings', [BookingController::class, 'myBookings']);
            Route::post('/',           [BookingController::class, 'createBooking']);
            Route::get('/{id}',        [BookingController::class, 'show']);
            Route::post('/{id}/cancel',[BookingController::class, 'cancelBooking']);
        });

        // Payments
        Route::prefix('payments')->group(function () {
            Route::post('/',                       [PaymentController::class, 'createPayment']);
            Route::post('/{id}/upload-proof',      [PaymentController::class, 'uploadProof']);
            Route::get('/booking/{bookingId}',     [PaymentController::class, 'getPaymentByBooking']);
        });

        // Reviews
        Route::post('/reviews',       [ReviewController::class, 'store']);
        Route::put('/reviews/{id}',   [ReviewController::class, 'update']);
        Route::delete('/reviews/{id}',[ReviewController::class, 'destroy']);

        // Notifications
        Route::prefix('notifications')->group(function () {
            Route::get('/',                  [AuthController::class, 'getNotifications']);
            Route::post('/{id}/read',        [AuthController::class, 'markAsRead']);
            Route::post('/mark-all-read',    [AuthController::class, 'markAllAsRead']);
        });

        // =============================================
        // ADMIN ROUTES
        // =============================================
        Route::prefix('admin')->middleware('admin')->group(function () {

            // Dashboard
            Route::get('/dashboard',                    [AdminDashboardController::class, 'index']);
            Route::get('/dashboard/statistics',         [AdminDashboardController::class, 'getStatistics']);
            Route::get('/dashboard/recent-activities',  [AdminDashboardController::class, 'getRecentActivities']);

            // Cars
            Route::prefix('cars')->group(function () {
                Route::get('/',                         [AdminCarController::class, 'index']);
                Route::post('/',                        [AdminCarController::class, 'store']);
                Route::get('/{id}',                     [AdminCarController::class, 'show']);
                Route::put('/{id}',                     [AdminCarController::class, 'update']);
                Route::delete('/{id}',                  [AdminCarController::class, 'destroy']);
                Route::post('/{id}/upload-images',      [AdminCarController::class, 'uploadImages']);
                Route::post('/{id}/remove-image',       [AdminCarController::class, 'removeImage']);
                Route::post('/{id}/update-status',      [AdminCarController::class, 'updateStatus']);
                Route::post('/{id}/schedule-maintenance',[AdminCarController::class, 'scheduleMaintenance']);
                Route::get('/{id}/booking-history',     [AdminCarController::class, 'getBookingHistory']);
            });

            // Bookings
            Route::prefix('bookings')->group(function () {
                Route::get('/',                 [AdminBookingController::class, 'index']);
                Route::get('/{id}',             [AdminBookingController::class, 'show']);
                Route::put('/{id}',             [AdminBookingController::class, 'update']);
                Route::post('/{id}/confirm',    [AdminBookingController::class, 'confirmBooking']);
                Route::post('/{id}/cancel',     [AdminBookingController::class, 'cancelBooking']);
                Route::post('/{id}/complete',   [AdminBookingController::class, 'completeBooking']);
            });

            // Payments
            Route::prefix('payments')->group(function () {
                Route::get('/',             [AdminPaymentController::class, 'index']);
                Route::get('/pending',      [AdminPaymentController::class, 'getPendingPayments']);
                Route::get('/{id}',         [AdminPaymentController::class, 'show']);
                Route::post('/{id}/verify', [AdminPaymentController::class, 'verifyPayment']);
                Route::post('/{id}/reject', [AdminPaymentController::class, 'rejectPayment']);
            });

            // Users
            Route::prefix('users')->group(function () {
                Route::get('/',                 [AdminUserController::class, 'index']);
                Route::post('/',                [AdminUserController::class, 'store']);
                Route::get('/{id}',             [AdminUserController::class, 'show']);
                Route::put('/{id}',             [AdminUserController::class, 'update']);
                Route::delete('/{id}',          [AdminUserController::class, 'destroy']);
                Route::post('/{id}/block',      [AdminUserController::class, 'blockUser']);
                Route::post('/{id}/unblock',    [AdminUserController::class, 'unblockUser']);
            });

            // Reviews
            Route::prefix('reviews')->group(function () {
                Route::get('/',                 [AdminReviewController::class, 'index']);
                Route::get('/pending',          [AdminReviewController::class, 'getPendingReviews']);
                Route::post('/{id}/approve',    [AdminReviewController::class, 'approve']);
                Route::post('/{id}/reject',     [AdminReviewController::class, 'reject']);
                Route::post('/{id}/feature',    [AdminReviewController::class, 'toggleFeature']);
                Route::delete('/{id}',          [AdminReviewController::class, 'destroy']);
            });

            // Promotions
            Route::prefix('promotions')->group(function () {
                Route::get('/',                     [AdminPromotionController::class, 'index']);
                Route::post('/',                    [AdminPromotionController::class, 'store']);
                Route::get('/{id}',                 [AdminPromotionController::class, 'show']);
                Route::put('/{id}',                 [AdminPromotionController::class, 'update']);
                Route::delete('/{id}',              [AdminPromotionController::class, 'destroy']);
                Route::post('/{id}/toggle-status',  [AdminPromotionController::class, 'toggleStatus']);
            });

            // Locations
            Route::prefix('locations')->group(function () {
                Route::get('/',                     [AdminLocationController::class, 'index']);
                Route::post('/',                    [AdminLocationController::class, 'store']);
                Route::get('/{id}',                 [AdminLocationController::class, 'show']);
                Route::put('/{id}',                 [AdminLocationController::class, 'update']);
                Route::delete('/{id}',              [AdminLocationController::class, 'destroy']);
                Route::post('/{id}/toggle-status',  [AdminLocationController::class, 'toggleStatus']);
            });

            // Settings
            Route::prefix('settings')->group(function () {
                Route::get('/',                         [AdminSettingController::class, 'index']);
                Route::get('/group/{group}',            [AdminSettingController::class, 'getByGroup']);
                Route::post('/update',                  [AdminSettingController::class, 'updateSettings']);
                Route::post('/update-contact',          [AdminSettingController::class, 'updateContactSettings']);
                Route::post('/update-payment',          [AdminSettingController::class, 'updatePaymentSettings']);
                Route::post('/update-about',            [AdminSettingController::class, 'updateAboutSettings']);
                Route::post('/update-tours',            [AdminSettingController::class, 'updateToursSettings']);
                Route::post('/upload-tour-image',       [AdminSettingController::class, 'uploadTourImage']);
                Route::post('/update-contact-page',     [AdminSettingController::class, 'updateContactPageSettings']);
            });

            // Facilities
            Route::prefix('facilities')->group(function () {
                Route::get('/',                     [AdminFacilityController::class, 'index']);
                Route::post('/',                    [AdminFacilityController::class, 'store']);
                Route::get('/{id}',                 [AdminFacilityController::class, 'show']);
                Route::put('/{id}',                 [AdminFacilityController::class, 'update']);
                Route::delete('/{id}',              [AdminFacilityController::class, 'destroy']);
                Route::post('/{id}/toggle-status',  [AdminFacilityController::class, 'toggleStatus']);
            });

            // Bank Accounts
            Route::prefix('bank-accounts')->group(function () {
                Route::get('/',                     [AdminBankAccountController::class, 'index']);
                Route::post('/',                    [AdminBankAccountController::class, 'store']);
                Route::put('/{id}',                 [AdminBankAccountController::class, 'update']);
                Route::delete('/{id}',              [AdminBankAccountController::class, 'destroy']);
                Route::post('/{id}/toggle-status',  [AdminBankAccountController::class, 'toggleStatus']);
            });

            // Reports
            Route::prefix('reports')->group(function () {
                Route::get('/bookings',         [AdminReportController::class, 'bookingReport']);
                Route::get('/revenue',          [AdminReportController::class, 'revenueReport']);
                Route::get('/cars-performance', [AdminReportController::class, 'carsPerformanceReport']);
                Route::get('/user-statistics',  [AdminReportController::class, 'userStatistics']);
                Route::post('/export',          [AdminReportController::class, 'exportReport']);
            });
        });
    });
});

// Fallback
Route::fallback(fn() => response()->json(['success' => false, 'message' => 'Endpoint tidak ditemukan'], 404));
