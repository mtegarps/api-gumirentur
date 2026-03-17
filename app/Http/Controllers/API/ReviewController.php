<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Models\Booking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ReviewController extends Controller
{
    /**
     * @OA\Get(
     *     path="/reviews",
     *     tags={"Reviews"},
     *     summary="Daftar review yang telah disetujui",
     *     @OA\Parameter(name="car_id",  in="query"),
     *     @OA\Parameter(name="rating",  in="query", description="1-5"),
     *     @OA\Parameter(name="featured",in="query", description="true/false"),
     *     @OA\Response(response=200, description="Daftar review")
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $query = Review::with(['car', 'user'])->where('is_approved', true);

        if ($request->filled('car_id'))  $query->where('car_id', $request->car_id);
        if ($request->filled('rating'))  $query->where('rating', $request->rating);
        if ($request->filled('featured')) $query->where('is_featured', true);

        return response()->json(['success' => true, 'data' => $query->latest()->paginate(10)]);
    }

    /**
     * @OA\Get(
     *     path="/cars/{carId}/reviews",
     *     tags={"Reviews"},
     *     summary="Review untuk mobil tertentu",
     *     @OA\Parameter(name="carId", in="path", required=true),
     *     @OA\Response(response=200, description="Review mobil")
     * )
     */
    public function getCarReviews(int $carId): JsonResponse
    {
        $reviews = Review::with(['user'])
            ->where('car_id', $carId)
            ->where('is_approved', true)
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data'    => [
                'reviews'        => $reviews,
                'average_rating' => round($reviews->avg('rating'), 2),
                'total_reviews'  => $reviews->count(),
                'rating_breakdown' => $reviews->groupBy('rating')->map->count(),
            ],
        ]);
    }

    /**
     * @OA\Post(
     *     path="/reviews",
     *     tags={"Reviews"},
     *     summary="Kirim review untuk booking yang selesai",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(required=true,
     *         @OA\JsonContent(
     *             required={"booking_id","rating"},
     *             @OA\Property(property="booking_id", type="integer"),
     *             @OA\Property(property="rating",     type="integer", example=5),
     *             @OA\Property(property="comment",    type="string")
     *         )
     *     ),
     *     @OA\Response(response=201, description="Review berhasil dikirim"),
     *     @OA\Response(response=400, description="Booking belum selesai atau sudah diulas")
     * )
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'booking_id' => 'required|exists:bookings,id',
            'rating'     => 'required|integer|min:1|max:5',
            'comment'    => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $booking = Booking::findOrFail($request->booking_id);

        if (!$booking->canBeReviewed()) {
            return response()->json(['success' => false, 'message' => 'Booking ini tidak dapat diulas (belum selesai atau sudah diulas)'], 400);
        }

        $review = Review::create([
            'booking_id'  => $booking->id,
            'user_id'     => $request->user()->id,
            'car_id'      => $booking->car_id,
            'rating'      => $request->rating,
            'comment'     => $request->comment,
            'is_approved' => false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Review berhasil dikirim. Menunggu persetujuan admin.',
            'data'    => $review,
        ], 201);
    }

    /**
     * @OA\Put(
     *     path="/reviews/{id}",
     *     tags={"Reviews"},
     *     summary="Edit review",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true),
     *     @OA\RequestBody(@OA\JsonContent(
     *         @OA\Property(property="rating",  type="integer"),
     *         @OA\Property(property="comment", type="string")
     *     )),
     *     @OA\Response(response=200, description="Review diperbarui")
     * )
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $review = Review::where('user_id', $request->user()->id)->findOrFail($id);

        $review->update($request->only(['rating', 'comment']));
        $review->update(['is_approved' => false]); // Reset approval

        return response()->json(['success' => true, 'message' => 'Review diperbarui', 'data' => $review]);
    }

    /**
     * @OA\Delete(
     *     path="/reviews/{id}",
     *     tags={"Reviews"},
     *     summary="Hapus review",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true),
     *     @OA\Response(response=200, description="Review dihapus")
     * )
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $review = Review::where('user_id', $request->user()->id)->findOrFail($id);
        $car    = $review->car;
        $review->delete();
        $car->updateRating();

        return response()->json(['success' => true, 'message' => 'Review berhasil dihapus']);
    }
}
