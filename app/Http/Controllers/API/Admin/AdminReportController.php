<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Payment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminReportController extends Controller
{
    /**
     * @OA\Get(
     *     path="/admin/reports/bookings",
     *     tags={"Admin - Reports"},
     *     summary="Laporan booking",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="date_from", in="query", required=true),
     *     @OA\Parameter(name="date_to",   in="query", required=true),
     *     @OA\Parameter(name="status",    in="query"),
     *     @OA\Response(response=200, description="Laporan booking")
     * )
     */
    public function bookingReport(Request $request): JsonResponse
    {
        $query = Booking::with(['car', 'user']);

        if ($request->filled('date_from')) $query->whereDate('created_at', '>=', $request->date_from);
        if ($request->filled('date_to'))   $query->whereDate('created_at', '<=', $request->date_to);
        if ($request->filled('status'))    $query->where('status', $request->status);

        $bookings = $query->get();

        return response()->json([
            'success' => true,
            'data'    => [
                'summary' => [
                    'total_bookings'   => $bookings->count(),
                    'total_revenue'    => $bookings->whereIn('status', ['confirmed', 'ongoing', 'completed'])->sum('total_amount'),
                    'completed'        => $bookings->where('status', 'completed')->count(),
                    'cancelled'        => $bookings->where('status', 'cancelled')->count(),
                    'pending_payment'  => $bookings->where('status', 'pending_payment')->count(),
                ],
                'status_breakdown' => $bookings->groupBy('status')->map->count(),
                'bookings'         => $bookings->values(),
            ],
        ]);
    }

    /**
     * @OA\Get(
     *     path="/admin/reports/revenue",
     *     tags={"Admin - Reports"},
     *     summary="Laporan pendapatan",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="date_from", in="query", required=true),
     *     @OA\Parameter(name="date_to",   in="query", required=true),
     *     @OA\Parameter(name="group_by",  in="query", description="daily|monthly|yearly"),
     *     @OA\Response(response=200, description="Laporan pendapatan")
     * )
     */
    public function revenueReport(Request $request): JsonResponse
    {
        $query = Payment::where('status', 'verified');

        if ($request->filled('date_from')) $query->whereDate('created_at', '>=', $request->date_from);
        if ($request->filled('date_to'))   $query->whereDate('created_at', '<=', $request->date_to);

        $groupBy = $request->get('group_by', 'monthly');

        if ($groupBy === 'daily') {
            $breakdown = (clone $query)->selectRaw('DATE(created_at) as period, SUM(amount) as total, COUNT(*) as count')
                ->groupBy('period')->orderBy('period')->get();
        } elseif ($groupBy === 'yearly') {
            $breakdown = (clone $query)->selectRaw('YEAR(created_at) as period, SUM(amount) as total, COUNT(*) as count')
                ->groupBy('period')->orderBy('period')->get();
        } else {
            $breakdown = (clone $query)->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as period, SUM(amount) as total, COUNT(*) as count")
                ->groupBy('period')->orderBy('period')->get();
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'total_revenue' => $query->sum('amount'),
                'total_transactions' => $query->count(),
                'breakdown' => $breakdown,
            ],
        ]);
    }

    /**
     * @OA\Get(
     *     path="/admin/reports/cars-performance",
     *     tags={"Admin - Reports"},
     *     summary="Laporan performa mobil",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="date_from", in="query"),
     *     @OA\Parameter(name="date_to",   in="query"),
     *     @OA\Response(response=200, description="Laporan performa mobil")
     * )
     */
    public function carsPerformanceReport(Request $request): JsonResponse
    {
        $cars = Car::withCount(['bookings' => function ($q) use ($request) {
            if ($request->filled('date_from')) $q->whereDate('created_at', '>=', $request->date_from);
            if ($request->filled('date_to'))   $q->whereDate('created_at', '<=', $request->date_to);
        }])
        ->get()
        ->map(fn($car) => [
            'id'               => $car->id,
            'name'             => $car->name,
            'type'             => $car->type,
            'price_per_day'    => $car->price_per_day,
            'rating'           => $car->rating,
            'total_reviews'    => $car->total_reviews,
            'total_bookings'   => $car->bookings_count,
            'status'           => $car->status,
        ])
        ->sortByDesc('total_bookings')
        ->values();

        return response()->json(['success' => true, 'data' => $cars]);
    }

    /**
     * @OA\Get(
     *     path="/admin/reports/user-statistics",
     *     tags={"Admin - Reports"},
     *     summary="Statistik pengguna",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="Statistik user")
     * )
     */
    public function userStatistics(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => [
                'total_users'          => User::where('role', 'user')->count(),
                'active_users'         => User::where('role', 'user')->where('status', 'active')->count(),
                'blocked_users'        => User::where('role', 'user')->where('status', 'blocked')->count(),
                'new_users_this_month' => User::where('role', 'user')->whereMonth('created_at', Carbon::now()->month)->count(),
                'new_users_this_year'  => User::where('role', 'user')->whereYear('created_at', Carbon::now()->year)->count(),
                'users_with_bookings'  => User::where('role', 'user')->has('bookings')->count(),
            ],
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/reports/export",
     *     tags={"Admin - Reports"},
     *     summary="Export laporan",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         @OA\Property(property="report_type", type="string", example="bookings"),
     *         @OA\Property(property="format",      type="string", example="excel"),
     *         @OA\Property(property="date_from",   type="string"),
     *         @OA\Property(property="date_to",     type="string")
     *     )),
     *     @OA\Response(response=200, description="Export berhasil")
     * )
     */
    public function exportReport(Request $request): JsonResponse
    {
        // TODO: Implement Excel export dengan Maatwebsite Excel
        return response()->json([
            'success' => true,
            'message' => 'Fitur export memerlukan package maatwebsite/excel. Pasang dengan: composer require maatwebsite/excel',
        ]);
    }
}
