<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\Promotion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AdminPromotionController extends Controller
{
    /**
     * @OA\Get(path="/admin/promotions", tags={"Admin - Promotions"}, summary="Daftar semua promo",
     *     security={{"bearerAuth":{}}}, @OA\Response(response=200, description="Daftar promo") )
     */
    public function index(): JsonResponse
    {
        return response()->json(['success' => true, 'data' => Promotion::latest()->get()]);
    }

    /**
     * @OA\Post(path="/admin/promotions", tags={"Admin - Promotions"}, summary="Buat promo baru",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"name","code","type","value","start_date","end_date"},
     *         @OA\Property(property="name",        type="string",  example="Promo Lebaran"),
     *         @OA\Property(property="code",        type="string",  example="LEBARAN20"),
     *         @OA\Property(property="type",        type="string",  example="percentage"),
     *         @OA\Property(property="value",       type="number",  example=20),
     *         @OA\Property(property="min_transaction", type="number"),
     *         @OA\Property(property="max_discount",    type="number"),
     *         @OA\Property(property="usage_limit",     type="integer"),
     *         @OA\Property(property="start_date",  type="string",  example="2024-03-01"),
     *         @OA\Property(property="end_date",    type="string",  example="2024-04-30")
     *     )),
     *     @OA\Response(response=201, description="Promo berhasil dibuat") )
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name'            => 'required|string',
            'code'            => 'required|string|unique:promotions',
            'type'            => 'required|in:percentage,fixed',
            'value'           => 'required|numeric|min:0',
            'min_transaction' => 'nullable|numeric|min:0',
            'max_discount'    => 'nullable|numeric|min:0',
            'usage_limit'     => 'nullable|integer|min:1',
            'start_date'      => 'required|date',
            'end_date'        => 'required|date|after:start_date',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $promo = Promotion::create($request->all());

        return response()->json(['success' => true, 'message' => 'Promo berhasil dibuat', 'data' => $promo], 201);
    }

    /**
     * @OA\Get(path="/admin/promotions/{id}", tags={"Admin - Promotions"}, summary="Detail promo",
     *     security={{"bearerAuth":{}}}, @OA\Parameter(name="id", in="path", required=true),
     *     @OA\Response(response=200, description="Detail promo") )
     */
    public function show(int $id): JsonResponse
    {
        return response()->json(['success' => true, 'data' => Promotion::findOrFail($id)]);
    }

    /**
     * @OA\Put(path="/admin/promotions/{id}", tags={"Admin - Promotions"}, summary="Update promo",
     *     security={{"bearerAuth":{}}}, @OA\Parameter(name="id", in="path", required=true),
     *     @OA\Response(response=200, description="Promo diperbarui") )
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'code'  => 'sometimes|string|unique:promotions,code,' . $id,
            'type'  => 'sometimes|in:percentage,fixed',
            'value' => 'sometimes|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $promo = Promotion::findOrFail($id);
        $promo->update($request->all());

        return response()->json(['success' => true, 'message' => 'Promo berhasil diperbarui', 'data' => $promo]);
    }

    /**
     * @OA\Delete(path="/admin/promotions/{id}", tags={"Admin - Promotions"}, summary="Hapus promo",
     *     security={{"bearerAuth":{}}}, @OA\Parameter(name="id", in="path", required=true),
     *     @OA\Response(response=200, description="Promo dihapus") )
     */
    public function destroy(int $id): JsonResponse
    {
        Promotion::findOrFail($id)->delete();
        return response()->json(['success' => true, 'message' => 'Promo berhasil dihapus']);
    }

    /**
     * @OA\Post(path="/admin/promotions/{id}/toggle-status", tags={"Admin - Promotions"}, summary="Toggle status aktif promo",
     *     security={{"bearerAuth":{}}}, @OA\Parameter(name="id", in="path", required=true),
     *     @OA\Response(response=200, description="Status promo diperbarui") )
     */
    public function toggleStatus(int $id): JsonResponse
    {
        $promo = Promotion::findOrFail($id);
        $promo->update(['is_active' => !$promo->is_active]);

        return response()->json(['success' => true, 'message' => 'Status promo diperbarui', 'data' => $promo]);
    }
}
