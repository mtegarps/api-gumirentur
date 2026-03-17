<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Booking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class PaymentController extends Controller
{
    /**
     * @OA\Post(
     *     path="/payments",
     *     tags={"Payments"},
     *     summary="Buat record pembayaran",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(required=true,
     *         @OA\JsonContent(
     *             required={"booking_id","payment_method"},
     *             @OA\Property(property="booking_id",      type="integer", example=1),
     *             @OA\Property(property="payment_method",  type="string",  example="bank_transfer"),
     *             @OA\Property(property="bank_name",       type="string",  example="Bank BCA"),
     *             @OA\Property(property="account_number",  type="string"),
     *             @OA\Property(property="account_holder",  type="string")
     *         )
     *     ),
     *     @OA\Response(response=201, description="Record pembayaran dibuat")
     * )
     */
    public function createPayment(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'booking_id'     => 'required|exists:bookings,id',
            'payment_method' => 'required|in:bank_transfer,cash,e_wallet',
            'bank_name'      => 'required_if:payment_method,bank_transfer',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $booking = Booking::findOrFail($request->booking_id);

        if ($booking->payment) {
            return response()->json(['success' => false, 'message' => 'Pembayaran sudah dibuat untuk booking ini'], 400);
        }

        $payment = Payment::create([
            'booking_id'      => $booking->id,
            'payment_method'  => $request->payment_method,
            'amount'          => $booking->total_amount,
            'bank_name'       => $request->bank_name,
            'account_number'  => $request->account_number,
            'account_holder'  => $request->account_holder,
            'status'          => 'pending',
        ]);

        return response()->json(['success' => true, 'message' => 'Record pembayaran berhasil dibuat', 'data' => $payment], 201);
    }

    /**
     * @OA\Post(
     *     path="/payments/{id}/upload-proof",
     *     tags={"Payments"},
     *     summary="Upload bukti pembayaran",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true),
     *     @OA\RequestBody(required=true,
     *         @OA\MediaType(mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 required={"payment_proof","payment_date"},
     *                 @OA\Property(property="payment_proof", type="string", format="binary"),
     *                 @OA\Property(property="payment_date",  type="string", format="date")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=200, description="Bukti pembayaran diupload")
     * )
     */
    public function uploadProof(Request $request, int $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'payment_proof' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
            'payment_date'  => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $payment = Payment::findOrFail($id);

        if ($payment->payment_proof) {
            Storage::delete('public/payments/' . $payment->payment_proof);
        }

        $file     = $request->file('payment_proof');
        $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
        $file->storeAs('public/payments', $filename);

        $payment->update([
            'payment_proof' => $filename,
            'payment_date'  => $request->payment_date ?? now()->toDateString(),
            'bank_name'     => $request->bank_name ?? $payment->bank_name,
            'status'        => 'pending',
        ]);

        $payment->booking->update(['status' => 'waiting_verification']);

        return response()->json(['success' => true, 'message' => 'Bukti pembayaran berhasil diupload', 'data' => $payment]);
    }

    /**
     * Create payment for guest booking (public, no auth required)
     */
    public function createGuestPayment(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'booking_id'     => 'required|exists:bookings,id',
            'payment_method' => 'required|in:bank_transfer,cash,e_wallet',
            'bank_name'      => 'required_if:payment_method,bank_transfer',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $booking = Booking::findOrFail($request->booking_id);

        // Only allow guest bookings through this endpoint
        if (!$booking->is_guest) {
            return response()->json(['success' => false, 'message' => 'Gunakan endpoint payment yang terautentikasi untuk booking member'], 403);
        }

        if ($booking->payment) {
            return response()->json(['success' => true, 'message' => 'Pembayaran sudah ada', 'data' => $booking->payment]);
        }

        $payment = Payment::create([
            'booking_id'     => $booking->id,
            'payment_method' => $request->payment_method,
            'amount'         => $booking->total_amount,
            'bank_name'      => $request->bank_name,
            'status'         => 'pending',
        ]);

        return response()->json(['success' => true, 'message' => 'Record pembayaran berhasil dibuat', 'data' => $payment], 201);
    }

    /**
     * Upload proof for guest booking (public, no auth required)
     */
    public function uploadGuestProof(Request $request, int $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'payment_proof' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $payment = Payment::with('booking')->findOrFail($id);

        // Safety check: only guest bookings
        if (!$payment->booking->is_guest) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak'], 403);
        }

        if ($payment->payment_proof) {
            Storage::delete('public/payments/' . $payment->payment_proof);
        }

        $file     = $request->file('payment_proof');
        $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
        $file->storeAs('public/payments', $filename);

        $payment->update([
            'payment_proof' => $filename,
            'payment_date'  => now()->toDateString(),
            'bank_name'     => $request->bank_name ?? $payment->bank_name,
            'status'        => 'pending',
        ]);

        $payment->booking->update(['status' => 'waiting_verification']);

        return response()->json(['success' => true, 'message' => 'Bukti pembayaran berhasil diupload', 'data' => $payment]);
    }

    /**
     * @OA\Get(
     *     path="/payments/booking/{bookingId}",
     *     tags={"Payments"},
     *     summary="Ambil pembayaran berdasarkan booking",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="bookingId", in="path", required=true),
     *     @OA\Response(response=200, description="Data pembayaran")
     * )
     */
    public function getPaymentByBooking(int $bookingId): JsonResponse
    {
        $payment = Payment::where('booking_id', $bookingId)->with('booking')->first();

        if (!$payment) {
            return response()->json(['success' => false, 'message' => 'Pembayaran tidak ditemukan'], 404);
        }

        return response()->json(['success' => true, 'data' => $payment]);
    }
}
