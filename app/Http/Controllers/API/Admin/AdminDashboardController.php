<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Payment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

class AdminDashboardController extends Controller
{
    /**
     * @OA\Get(
     *     path="/admin/dashboard",
     *     tags={"Admin - Dashboard"},
     *     summary="Statistik utama dashboard",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="Statistik dashboard")
     * )
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => [
                'total_cars'          => Car::count(),
                'available_cars'      => Car::where('status', 'available')->count(),
                'booked_cars'         => Car::where('status', 'booked')->count(),
                'maintenance_cars'    => Car::where('status', 'maintenance')->count(),
                'total_bookings'      => Booking::count(),
                'pending_bookings'    => Booking::where('status', 'pending_payment')->count(),
                'waiting_verification'=> Booking::where('status', 'waiting_verification')->count(),
                'confirmed_bookings'  => Booking::where('status', 'confirmed')->count(),
                'ongoing_bookings'    => Booking::where('status', 'ongoing')->count(),
                'total_users'         => User::where('role', 'user')->count(),
                'active_users'        => User::where('role', 'user')->where('status', 'active')->count(),
                'total_revenue'       => Payment::where('status', 'verified')->sum('amount'),
                'monthly_revenue'     => Payment::where('status', 'verified')->whereMonth('created_at', Carbon::now()->month)->sum('amount'),
                'pending_payments'    => Payment::where('status', 'pending')->count(),
            ],
        ]);
    }

    /**
     * @OA\Get(
     *     path="/admin/dashboard/statistics",
     *     tags={"Admin - Dashboard"},
     *     summary="Statistik detail untuk grafik",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="Data statistik")
     * )
     */
    public function getStatistics(): JsonResponse
    {
        $monthlyBookings = Booking::selectRaw('MONTH(created_at) as month, YEAR(created_at) as year, COUNT(*) as count')
            ->whereYear('created_at', Carbon::now()->year)
            ->groupBy('year', 'month')
            ->orderBy('month')
            ->get();

        $monthlyRevenue = Payment::selectRaw('MONTH(created_at) as month, SUM(amount) as total')
            ->where('status', 'verified')
            ->whereYear('created_at', Carbon::now()->year)
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        $popularCars = Car::withCount('bookings')
            ->orderBy('bookings_count', 'desc')
            ->limit(5)
            ->get(['id', 'name', 'brand', 'type', 'price_per_day', 'rating']);

        $bookingStatusBreakdown = Booking::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        return response()->json([
            'success' => true,
            'data'    => [
                'monthly_bookings'         => $monthlyBookings,
                'monthly_revenue'          => $monthlyRevenue,
                'popular_cars'             => $popularCars,
                'booking_status_breakdown' => $bookingStatusBreakdown,
            ],
        ]);
    }

    /**
     * @OA\Get(
     *     path="/admin/dashboard/recent-activities",
     *     tags={"Admin - Dashboard"},
     *     summary="Aktivitas terbaru",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="Aktivitas terbaru")
     * )
     */
    public function getRecentActivities(): JsonResponse
    {
        $recentBookings  = Booking::with('car')->latest()->limit(5)->get();
        $recentPayments  = Payment::with('booking')->latest()->limit(5)->get();

        return response()->json([
            'success' => true,
            'data'    => [
                'recent_bookings' => $recentBookings,
                'recent_payments' => $recentPayments,
            ],
        ]);
    }
}
