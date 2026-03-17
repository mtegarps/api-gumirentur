<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\Location;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AdminLocationController extends Controller
{
    /**
     * @OA\Get(path="/admin/locations", tags={"Admin - Locations"}, summary="Daftar semua lokasi",
     *     security={{"bearerAuth":{}}}, @OA\Response(response=200, description="Daftar lokasi") )
     */
    public function index(): JsonResponse
    {
        return response()->json(['success' => true, 'data' => Location::latest()->get()]);
    }

    /**
     * @OA\Post(path="/admin/locations", tags={"Admin - Locations"}, summary="Tambah lokasi baru",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"name","address","city","province"},
     *         @OA\Property(property="name",          type="string",  example="Cabang Yogyakarta"),
     *         @OA\Property(property="address",       type="string"),
     *         @OA\Property(property="city",          type="string",  example="Yogyakarta"),
     *         @OA\Property(property="province",      type="string",  example="DI Yogyakarta"),
     *         @OA\Property(property="phone",         type="string"),
     *         @OA\Property(property="opening_time",  type="string",  example="08:00"),
     *         @OA\Property(property="closing_time",  type="string",  example="20:00"),
     *         @OA\Property(property="latitude",      type="number"),
     *         @OA\Property(property="longitude",     type="number")
     *     )),
     *     @OA\Response(response=201, description="Lokasi berhasil ditambahkan") )
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name'     => 'required|string',
            'address'  => 'required|string',
            'city'     => 'required|string',
            'province' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $location = Location::create($request->all());

        return response()->json(['success' => true, 'message' => 'Lokasi berhasil ditambahkan', 'data' => $location], 201);
    }

    /**
     * @OA\Get(path="/admin/locations/{id}", tags={"Admin - Locations"}, summary="Detail lokasi",
     *     security={{"bearerAuth":{}}}, @OA\Parameter(name="id", in="path", required=true),
     *     @OA\Response(response=200, description="Detail lokasi") )
     */
    public function show(int $id): JsonResponse
    {
        return response()->json(['success' => true, 'data' => Location::findOrFail($id)]);
    }

    /**
     * @OA\Put(path="/admin/locations/{id}", tags={"Admin - Locations"}, summary="Update lokasi",
     *     security={{"bearerAuth":{}}}, @OA\Parameter(name="id", in="path", required=true),
     *     @OA\Response(response=200, description="Lokasi diperbarui") )
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $location = Location::findOrFail($id);
        $location->update($request->all());

        return response()->json(['success' => true, 'message' => 'Lokasi berhasil diperbarui', 'data' => $location]);
    }

    /**
     * @OA\Delete(path="/admin/locations/{id}", tags={"Admin - Locations"}, summary="Hapus lokasi",
     *     security={{"bearerAuth":{}}}, @OA\Parameter(name="id", in="path", required=true),
     *     @OA\Response(response=200, description="Lokasi dihapus") )
     */
    public function destroy(int $id): JsonResponse
    {
        Location::findOrFail($id)->delete();
        return response()->json(['success' => true, 'message' => 'Lokasi berhasil dihapus']);
    }

    /**
     * @OA\Post(path="/admin/locations/{id}/toggle-status", tags={"Admin - Locations"}, summary="Toggle status lokasi",
     *     security={{"bearerAuth":{}}}, @OA\Parameter(name="id", in="path", required=true),
     *     @OA\Response(response=200, description="Status diperbarui") )
     */
    public function toggleStatus(int $id): JsonResponse
    {
        $location = Location::findOrFail($id);
        $location->update(['is_active' => !$location->is_active]);

        return response()->json(['success' => true, 'message' => 'Status lokasi diperbarui', 'data' => $location]);
    }
}
