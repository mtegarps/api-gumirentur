<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminReviewController extends Controller
{
    /**
     * @OA\Get(path="/admin/reviews", tags={"Admin - Reviews"}, summary="Daftar semua review", security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="is_approved", in="query"),
     *     @OA\Parameter(name="car_id",      in="query"),
     *     @OA\Response(response=200, description="Daftar review") )
     */
    public function index(Request $request): JsonResponse
    {
        $query = Review::with(['car', 'user', 'booking']);

        if ($request->has('is_approved')) $query->where('is_approved', $request->boolean('is_approved'));
        if ($request->filled('car_id'))   $query->where('car_id', $request->car_id);

        return response()->json(['success' => true, 'data' => $query->latest()->paginate($request->get('per_page', 15))]);
    }

    /**
     * @OA\Get(path="/admin/reviews/pending", tags={"Admin - Reviews"}, summary="Review menunggu persetujuan",
     *     security={{"bearerAuth":{}}}, @OA\Response(response=200, description="Review pending") )
     */
    public function getPendingReviews(): JsonResponse
    {
        return response()->json(['success' => true, 'data' => Review::with(['car', 'user'])->where('is_approved', false)->latest()->get()]);
    }

    /**
     * @OA\Post(path="/admin/reviews/{id}/approve", tags={"Admin - Reviews"}, summary="Setujui review",
     *     security={{"bearerAuth":{}}}, @OA\Parameter(name="id", in="path", required=true),
     *     @OA\Response(response=200, description="Review disetujui") )
     */
    public function approve(Request $request, int $id): JsonResponse
    {
        $review = Review::findOrFail($id);
        $review->update(['is_approved' => true, 'approved_by' => $request->user()->id, 'approved_at' => now()]);
        $review->car->updateRating();

        return response()->json(['success' => true, 'message' => 'Review berhasil disetujui', 'data' => $review]);
    }

    /**
     * @OA\Post(path="/admin/reviews/{id}/reject", tags={"Admin - Reviews"}, summary="Tolak review",
     *     security={{"bearerAuth":{}}}, @OA\Parameter(name="id", in="path", required=true),
     *     @OA\Response(response=200, description="Review ditolak") )
     */
    public function reject(Request $request, int $id): JsonResponse
    {
        $review = Review::findOrFail($id);
        $review->update(['is_approved' => false]);

        return response()->json(['success' => true, 'message' => 'Review ditolak']);
    }

    /**
     * @OA\Post(path="/admin/reviews/{id}/feature", tags={"Admin - Reviews"}, summary="Toggle featured review",
     *     security={{"bearerAuth":{}}}, @OA\Parameter(name="id", in="path", required=true),
     *     @OA\Response(response=200, description="Status featured diperbarui") )
     */
    public function toggleFeature(int $id): JsonResponse
    {
        $review = Review::findOrFail($id);
        $review->update(['is_featured' => !$review->is_featured]);

        return response()->json(['success' => true, 'message' => 'Status featured diperbarui', 'data' => $review]);
    }

    /**
     * @OA\Delete(path="/admin/reviews/{id}", tags={"Admin - Reviews"}, summary="Hapus review",
     *     security={{"bearerAuth":{}}}, @OA\Parameter(name="id", in="path", required=true),
     *     @OA\Response(response=200, description="Review dihapus") )
     */
    public function destroy(int $id): JsonResponse
    {
        $review = Review::findOrFail($id);
        $car    = $review->car;
        $review->delete();
        $car->updateRating();

        return response()->json(['success' => true, 'message' => 'Review berhasil dihapus']);
    }
}
