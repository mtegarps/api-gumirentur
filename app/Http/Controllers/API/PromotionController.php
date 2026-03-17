<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Promotion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PromotionController extends Controller
{
    /**
     * @OA\Post(
     *     path="/promotions/validate",
     *     tags={"Promotions"},
     *     summary="Validasi kode promo",
     *     @OA\RequestBody(required=true,
     *         @OA\JsonContent(
     *             required={"code","subtotal"},
     *             @OA\Property(property="code",     type="string",  example="FIRST100"),
     *             @OA\Property(property="subtotal", type="number",  example=1500000)
     *         )
     *     ),
     *     @OA\Response(response=200, description="Kode promo valid beserta nilai diskon"),
     *     @OA\Response(response=400, description="Kode promo tidak valid"),
     *     @OA\Response(response=404, description="Kode promo tidak ditemukan")
     * )
     */
    public function validatePromoCode(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'code'     => 'required|string',
            'subtotal' => 'required|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $promo = Promotion::where('code', $request->code)->first();

        if (!$promo) {
            return response()->json(['success' => false, 'message' => 'Kode promo tidak ditemukan'], 404);
        }

        if (!$promo->isValid()) {
            return response()->json(['success' => false, 'message' => 'Kode promo sudah tidak berlaku atau habis digunakan'], 400);
        }

        if ($promo->min_transaction && $request->subtotal < $promo->min_transaction) {
            return response()->json([
                'success' => false,
                'message' => 'Minimum transaksi tidak terpenuhi. Minimum: Rp ' . number_format($promo->min_transaction, 0, ',', '.'),
            ], 400);
        }

        if ($promo->type === 'percentage') {
            $discount = ($request->subtotal * $promo->value) / 100;
            if ($promo->max_discount && $discount > $promo->max_discount) {
                $discount = $promo->max_discount;
            }
        } else {
            $discount = $promo->value;
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'promo'          => $promo,
                'discount_amount'=> $discount,
                'final_amount'   => $request->subtotal - $discount,
            ],
        ]);
    }
}
