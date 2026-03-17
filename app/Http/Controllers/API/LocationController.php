<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Location;
use Illuminate\Http\JsonResponse;

class LocationController extends Controller
{
    /**
     * @OA\Get(
     *     path="/locations",
     *     tags={"Locations"},
     *     summary="Daftar lokasi aktif",
     *     @OA\Response(response=200, description="Daftar lokasi")
     * )
     */
    public function index(): JsonResponse
    {
        return response()->json(['success' => true, 'data' => Location::where('is_active', true)->get()]);
    }

    /**
     * @OA\Get(
     *     path="/locations/{id}",
     *     tags={"Locations"},
     *     summary="Detail lokasi",
     *     @OA\Parameter(name="id", in="path", required=true),
     *     @OA\Response(response=200, description="Detail lokasi"),
     *     @OA\Response(response=404, description="Lokasi tidak ditemukan")
     * )
     */
    public function show(int $id): JsonResponse
    {
        $location = Location::find($id);

        if (!$location) {
            return response()->json(['success' => false, 'message' => 'Lokasi tidak ditemukan'], 404);
        }

        return response()->json(['success' => true, 'data' => $location]);
    }
}
