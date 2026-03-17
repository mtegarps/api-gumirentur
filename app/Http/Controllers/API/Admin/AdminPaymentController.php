<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AdminPaymentController extends Controller
{
    /**
     * @OA\Get(
     *     path="/admin/payments",
     *     tags={"Admin - Payments"},
     *     summary="Daftar semua pembayaran",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="status",    in="query"),
     *     @OA\Parameter(name="date_from", in="query"),
     *     @OA\Parameter(name="date_to",   in="query"),
     *     @OA\Parameter(name="per_page",  in="query"),
     *     @OA\Response(response=200, description="Daftar pembayaran")
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $query = Payment::with(['booking.car', 'verifier']);

        if ($request->filled('status'))    $query->where('status', $request->status);
        if ($request->filled('date_from')) $query->whereDate('created_at', '>=', $request->date_from);
        if ($request->filled('date_to'))   $query->whereDate('created_at', '<=', $request->date_to);

        return response()->json(['success' => true, 'data' => $query->latest()->paginate($request->get('per_page', 15))]);
    }

    /**
     * @OA\Get(
     *     path="/admin/payments/pending",
     *     tags={"Admin - Payments"},
     *     summary="Pembayaran menunggu verifikasi",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="Daftar pembayaran pending")
     * )
     */
    public function getPendingPayments(): JsonResponse
    {
        $payments = Payment::with(['booking.car'])
            ->where('status', 'pending')
            ->whereNotNull('payment_proof')
            ->latest()
            ->get();

        return response()->json(['success' => true, 'data' => $payments]);
    }

    /**
     * @OA\Get(
     *     path="/admin/payments/{id}",
     *     tags={"Admin - Payments"},
     *     summary="Detail pembayaran",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true),
     *     @OA\Response(response=200, description="Detail pembayaran")
     * )
     */
    public function show(int $id): JsonResponse
    {
        $payment = Payment::with(['booking.car', 'booking.user', 'verifier'])->findOrFail($id);
        return response()->json(['success' => true, 'data' => $payment]);
    }

    /**
     * @OA\Post(
     *     path="/admin/payments/{id}/verify",
     *     tags={"Admin - Payments"},
     *     summary="Verifikasi pembayaran",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true),
     *     @OA\RequestBody(@OA\JsonContent(@OA\Property(property="notes", type="string"))),
     *     @OA\Response(response=200, description="Pembayaran terverifikasi")
     * )
     */
    public function verifyPayment(Request $request, int $id): JsonResponse
    {
        $payment = Payment::findOrFail($id);

        if ($payment->status !== 'pending') {
            return response()->json(['success' => false, 'message' => 'Pembayaran sudah diproses sebelumnya'], 400);
        }

        $payment->update([
            'status'      => 'verified',
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
            'notes'       => $request->notes,
        ]);

        $payment->booking->update(['status' => 'confirmed']);
        $payment->booking->car->update(['status' => 'booked']);

        return response()->json(['success' => true, 'message' => 'Pembayaran berhasil diverifikasi', 'data' => $payment]);
    }

    /**
     * @OA\Post(
     *     path="/admin/payments/{id}/reject",
     *     tags={"Admin - Payments"},
     *     summary="Tolak pembayaran",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true),
     *     @OA\RequestBody(required=true,
     *         @OA\JsonContent(required={"reason"},
     *             @OA\Property(property="reason", type="string")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Pembayaran ditolak")
     * )
     */
    public function rejectPayment(Request $request, int $id): JsonResponse
    {
        $validator = Validator::make($request->all(), ['reason' => 'required|string']);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $payment = Payment::findOrFail($id);

        $payment->update([
            'status'           => 'rejected',
            'verified_by'      => $request->user()->id,
            'verified_at'      => now(),
            'rejection_reason' => $request->reason,
        ]);

        $payment->booking->update(['status' => 'pending_payment']);

        return response()->json(['success' => true, 'message' => 'Pembayaran ditolak', 'data' => $payment]);
    }
}
