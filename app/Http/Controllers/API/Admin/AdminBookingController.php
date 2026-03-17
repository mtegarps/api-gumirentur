<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminBookingController extends Controller
{
    /**
     * @OA\Get(
     *     path="/admin/bookings",
     *     tags={"Admin - Bookings"},
     *     summary="Daftar semua booking",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="status",    in="query"),
     *     @OA\Parameter(name="car_id",    in="query"),
     *     @OA\Parameter(name="date_from", in="query"),
     *     @OA\Parameter(name="date_to",   in="query"),
     *     @OA\Parameter(name="search",    in="query", description="Cari nomor booking/nama/email"),
     *     @OA\Parameter(name="per_page",  in="query"),
     *     @OA\Response(response=200, description="Daftar booking")
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $query = Booking::with(['car', 'user', 'pickupLocation', 'returnLocation', 'payment']);

        if ($request->filled('status'))    $query->where('status', $request->status);
        if ($request->filled('car_id'))    $query->where('car_id', $request->car_id);
        if ($request->filled('date_from')) $query->whereDate('created_at', '>=', $request->date_from);
        if ($request->filled('date_to'))   $query->whereDate('created_at', '<=', $request->date_to);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('booking_number', 'like', "%$s%")
                  ->orWhere('guest_name', 'like', "%$s%")
                  ->orWhere('guest_email', 'like', "%$s%")
                  ->orWhereHas('user', fn($u) => $u->where('name', 'like', "%$s%")->orWhere('email', 'like', "%$s%"));
            });
        }

        return response()->json(['success' => true, 'data' => $query->latest()->paginate($request->get('per_page', 15))]);
    }

    /**
     * @OA\Get(
     *     path="/admin/bookings/{id}",
     *     tags={"Admin - Bookings"},
     *     summary="Detail booking",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true),
     *     @OA\Response(response=200, description="Detail booking")
     * )
     */
    public function show(int $id): JsonResponse
    {
        $booking = Booking::with(['car', 'user', 'pickupLocation', 'returnLocation', 'payment', 'bookingFacilities.facility', 'review'])->findOrFail($id);
        return response()->json(['success' => true, 'data' => $booking]);
    }

    /**
     * @OA\Post(
     *     path="/admin/bookings/{id}/confirm",
     *     tags={"Admin - Bookings"},
     *     summary="Konfirmasi booking",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true),
     *     @OA\Response(response=200, description="Booking dikonfirmasi")
     * )
     */
    public function confirmBooking(int $id): JsonResponse
    {
        $booking = Booking::findOrFail($id);

        if ($booking->status !== 'waiting_verification') {
            return response()->json(['success' => false, 'message' => 'Hanya booking dengan status waiting_verification yang dapat dikonfirmasi'], 400);
        }

        $booking->update(['status' => 'confirmed']);
        $booking->car->update(['status' => 'booked']);

        return response()->json(['success' => true, 'message' => 'Booking berhasil dikonfirmasi', 'data' => $booking]);
    }

    /**
     * @OA\Post(
     *     path="/admin/bookings/{id}/cancel",
     *     tags={"Admin - Bookings"},
     *     summary="Batalkan booking (admin)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true),
     *     @OA\RequestBody(@OA\JsonContent(@OA\Property(property="reason", type="string"))),
     *     @OA\Response(response=200, description="Booking dibatalkan")
     * )
     */
    public function cancelBooking(Request $request, int $id): JsonResponse
    {
        $booking = Booking::findOrFail($id);
        $booking->update([
            'status'              => 'cancelled',
            'cancellation_reason' => $request->reason ?? 'Dibatalkan oleh admin',
            'cancelled_at'        => now(),
        ]);
        $booking->car->update(['status' => 'available']);

        return response()->json(['success' => true, 'message' => 'Booking berhasil dibatalkan']);
    }

    /**
     * @OA\Post(
     *     path="/admin/bookings/{id}/complete",
     *     tags={"Admin - Bookings"},
     *     summary="Selesaikan booking",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true),
     *     @OA\Response(response=200, description="Booking selesai")
     * )
     */
    public function completeBooking(int $id): JsonResponse
    {
        $booking = Booking::findOrFail($id);

        if (!in_array($booking->status, ['confirmed', 'ongoing'])) {
            return response()->json(['success' => false, 'message' => 'Booking tidak dapat diselesaikan pada status ini'], 400);
        }

        $booking->update(['status' => 'completed']);
        $booking->car->update(['status' => 'available']);

        return response()->json(['success' => true, 'message' => 'Booking berhasil diselesaikan', 'data' => $booking]);
    }

    /**
     * @OA\Put(
     *     path="/admin/bookings/{id}",
     *     tags={"Admin - Bookings"},
     *     summary="Update data booking",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true),
     *     @OA\Response(response=200, description="Booking diperbarui")
     * )
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $booking = Booking::findOrFail($id);
        $booking->update($request->only(['notes', 'status']));
        return response()->json(['success' => true, 'message' => 'Booking diperbarui', 'data' => $booking]);
    }
}
