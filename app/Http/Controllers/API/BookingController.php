<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Car;
use App\Models\CarFacility;
use App\Models\Promotion;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class BookingController extends Controller
{
    /**
     * @OA\Post(
     *     path="/bookings/guest",
     *     tags={"Bookings"},
     *     summary="Buat booking tanpa login (Guest)",
     *     @OA\RequestBody(required=true,
     *         @OA\JsonContent(
     *             required={"car_id","guest_name","guest_email","guest_phone","pickup_location_id","return_location_id","pickup_date","return_date"},
     *             @OA\Property(property="car_id",              type="integer", example=1),
     *             @OA\Property(property="guest_name",          type="string",  example="John Doe"),
     *             @OA\Property(property="guest_email",         type="string",  example="john@example.com"),
     *             @OA\Property(property="guest_phone",         type="string",  example="081234567890"),
     *             @OA\Property(property="guest_address",       type="string"),
     *             @OA\Property(property="pickup_location_id",  type="integer", example=1),
     *             @OA\Property(property="return_location_id",  type="integer", example=1),
     *             @OA\Property(property="pickup_date",         type="string",  example="2024-03-01"),
     *             @OA\Property(property="return_date",         type="string",  example="2024-03-03"),
     *             @OA\Property(property="facilities",          type="array", @OA\Items(
     *                 @OA\Property(property="id",       type="integer"),
     *                 @OA\Property(property="quantity", type="integer")
     *             )),
     *             @OA\Property(property="promo_code",    type="string"),
     *             @OA\Property(property="need_delivery", type="boolean"),
     *             @OA\Property(property="delivery_address", type="string"),
     *             @OA\Property(property="notes",         type="string")
     *         )
     *     ),
     *     @OA\Response(response=201, description="Booking berhasil dibuat"),
     *     @OA\Response(response=400, description="Mobil tidak tersedia"),
     *     @OA\Response(response=422, description="Validasi gagal")
     * )
     */
    public function createGuestBooking(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'car_id'               => 'required|exists:cars,id',
            'guest_name'           => 'required|string|max:255',
            'guest_email'          => 'required|email',
            'guest_phone'          => 'required|string|max:20',
            'guest_address'        => 'nullable|string',
            'pickup_location_id'   => 'required|exists:locations,id',
            'return_location_id'   => 'required|exists:locations,id',
            'pickup_date'          => 'required|date|after_or_equal:today',
            'return_date'          => 'required|date|after:pickup_date',
            'facilities'           => 'nullable|array',
            'facilities.*.id'      => 'required|exists:car_facilities,id',
            'facilities.*.quantity'=> 'required|integer|min:1',
            'promo_code'           => 'nullable|string',
            'need_delivery'        => 'boolean',
            'delivery_address'     => 'required_if:need_delivery,true',
            'notes'                => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Validasi gagal', 'errors' => $validator->errors()], 422);
        }

        return $this->processBooking($request, null);
    }

    /**
     * @OA\Post(
     *     path="/bookings",
     *     tags={"Bookings"},
     *     summary="Buat booking (user terautentikasi)",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(required=true,
     *         @OA\JsonContent(
     *             required={"car_id","pickup_location_id","return_location_id","pickup_date","return_date"},
     *             @OA\Property(property="car_id",             type="integer", example=1),
     *             @OA\Property(property="pickup_location_id", type="integer", example=1),
     *             @OA\Property(property="return_location_id", type="integer", example=1),
     *             @OA\Property(property="pickup_date",        type="string",  example="2024-03-01"),
     *             @OA\Property(property="return_date",        type="string",  example="2024-03-03"),
     *             @OA\Property(property="facilities",         type="array", @OA\Items(
     *                 @OA\Property(property="id",       type="integer"),
     *                 @OA\Property(property="quantity", type="integer")
     *             )),
     *             @OA\Property(property="promo_code",     type="string"),
     *             @OA\Property(property="need_delivery",  type="boolean"),
     *             @OA\Property(property="delivery_address", type="string"),
     *             @OA\Property(property="notes",          type="string")
     *         )
     *     ),
     *     @OA\Response(response=201, description="Booking berhasil dibuat")
     * )
     */
    public function createBooking(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'car_id'               => 'required|exists:cars,id',
            'pickup_location_id'   => 'required|exists:locations,id',
            'return_location_id'   => 'required|exists:locations,id',
            'pickup_date'          => 'required|date|after_or_equal:today',
            'return_date'          => 'required|date|after:pickup_date',
            'facilities'           => 'nullable|array',
            'facilities.*.id'      => 'required|exists:car_facilities,id',
            'facilities.*.quantity'=> 'required|integer|min:1',
            'promo_code'           => 'nullable|string',
            'need_delivery'        => 'boolean',
            'delivery_address'     => 'required_if:need_delivery,true',
            'notes'                => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        return $this->processBooking($request, $request->user());
    }

    private function processBooking(Request $request, $user): JsonResponse
    {
        try {
            DB::beginTransaction();

            $car        = Car::findOrFail($request->car_id);
            $pickupDate = Carbon::parse($request->pickup_date);
            $returnDate = Carbon::parse($request->return_date);

            if (!$car->isAvailableOn($pickupDate, $returnDate)) {
                return response()->json(['success' => false, 'message' => 'Mobil tidak tersedia pada tanggal yang dipilih'], 400);
            }

            $rentalDays     = $pickupDate->diffInDays($returnDate);
            $facilitiesTotal = 0;
            $facilitiesData  = [];

            if ($request->filled('facilities')) {
                foreach ($request->facilities as $item) {
                    $facility = CarFacility::findOrFail($item['id']);
                    $total    = $facility->price * $item['quantity'] * $rentalDays;
                    $facilitiesTotal += $total;
                    $facilitiesData[] = [
                        'car_facility_id' => $facility->id,
                        'quantity'        => $item['quantity'],
                        'price'           => $facility->price,
                        'total'           => $total,
                    ];
                }
            }

            $deliveryFee = ($request->boolean('need_delivery')) ? 50000 : 0;
            $subtotal    = ($car->price_per_day * $rentalDays) + $facilitiesTotal + $deliveryFee;
            $discount    = 0;
            $promoCode   = null;

            if ($request->filled('promo_code')) {
                $promo = Promotion::where('code', $request->promo_code)->first();
                if ($promo && $promo->isValid() && $subtotal >= ($promo->min_transaction ?? 0)) {
                    $discount  = $promo->type === 'percentage'
                        ? min(($subtotal * $promo->value / 100), $promo->max_discount ?? PHP_INT_MAX)
                        : $promo->value;
                    $promoCode = $promo->code;
                    $promo->incrementUsage();
                }
            }

            $booking = Booking::create([
                'user_id'            => $user?->id,
                'car_id'             => $car->id,
                'pickup_location_id' => $request->pickup_location_id,
                'return_location_id' => $request->return_location_id,
                'is_guest'           => $user === null,
                'guest_name'         => $user ? null : $request->guest_name,
                'guest_email'        => $user ? null : $request->guest_email,
                'guest_phone'        => $user ? null : $request->guest_phone,
                'guest_address'      => $user ? null : $request->guest_address,
                'pickup_date'        => $pickupDate,
                'return_date'        => $returnDate,
                'rental_days'        => $rentalDays,
                'car_price_per_day'  => $car->price_per_day,
                'facilities_total'   => $facilitiesTotal,
                'subtotal'           => $subtotal,
                'discount'           => $discount,
                'promo_code'         => $promoCode,
                'total_amount'       => $subtotal - $discount,
                'need_delivery'      => $request->boolean('need_delivery'),
                'delivery_address'   => $request->delivery_address,
                'delivery_fee'       => $deliveryFee,
                'status'             => 'pending_payment',
                'notes'              => $request->notes,
            ]);

            if (!empty($facilitiesData)) {
                $booking->bookingFacilities()->createMany($facilitiesData);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Booking berhasil dibuat',
                'data'    => $booking->load(['car', 'pickupLocation', 'returnLocation', 'bookingFacilities.facility']),
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Gagal membuat booking: ' . $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/bookings/my-bookings",
     *     tags={"Bookings"},
     *     summary="Riwayat booking user",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="status",   in="query"),
     *     @OA\Parameter(name="per_page", in="query"),
     *     @OA\Response(response=200, description="Daftar booking user")
     * )
     */
    public function myBookings(Request $request): JsonResponse
    {
        $query = $request->user()->bookings()->with(['car', 'pickupLocation', 'returnLocation', 'payment']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return response()->json(['success' => true, 'data' => $query->latest()->paginate($request->get('per_page', 10))]);
    }

    /**
     * @OA\Get(
     *     path="/bookings/track/{bookingNumber}",
     *     tags={"Bookings"},
     *     summary="Lacak booking dengan nomor & email (untuk guest)",
     *     @OA\Parameter(name="bookingNumber", in="path",  required=true),
     *     @OA\Parameter(name="email",         in="query", required=true),
     *     @OA\Response(response=200, description="Detail booking"),
     *     @OA\Response(response=404, description="Booking tidak ditemukan")
     * )
     */
    public function trackBooking(Request $request, string $bookingNumber): JsonResponse
    {
        $validator = Validator::make($request->all(), ['email' => 'required|email']);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $booking = Booking::where('booking_number', $bookingNumber)
            ->where(function ($q) use ($request) {
                $q->where('guest_email', $request->email)
                  ->orWhereHas('user', fn($q2) => $q2->where('email', $request->email));
            })
            ->with(['car', 'pickupLocation', 'returnLocation', 'payment', 'bookingFacilities.facility'])
            ->first();

        if (!$booking) {
            return response()->json(['success' => false, 'message' => 'Booking tidak ditemukan'], 404);
        }

        return response()->json(['success' => true, 'data' => $booking]);
    }

    /**
     * @OA\Get(
     *     path="/bookings/{id}",
     *     tags={"Bookings"},
     *     summary="Detail booking",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true),
     *     @OA\Response(response=200, description="Detail booking")
     * )
     */
    public function show(int $id): JsonResponse
    {
        $booking = Booking::with(['car', 'pickupLocation', 'returnLocation', 'payment', 'bookingFacilities.facility', 'review'])
            ->findOrFail($id);

        return response()->json(['success' => true, 'data' => $booking]);
    }

    /**
     * @OA\Post(
     *     path="/bookings/{id}/cancel",
     *     tags={"Bookings"},
     *     summary="Batalkan booking",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true),
     *     @OA\RequestBody(@OA\JsonContent(@OA\Property(property="reason", type="string"))),
     *     @OA\Response(response=200, description="Booking dibatalkan"),
     *     @OA\Response(response=400, description="Booking tidak bisa dibatalkan")
     * )
     */
    public function cancelBooking(Request $request, int $id): JsonResponse
    {
        $booking = Booking::findOrFail($id);

        if (!$booking->canBeCancelled()) {
            return response()->json(['success' => false, 'message' => 'Booking tidak dapat dibatalkan pada status saat ini'], 400);
        }

        $booking->update([
            'status'              => 'cancelled',
            'cancellation_reason' => $request->reason ?? 'Dibatalkan oleh pelanggan',
            'cancelled_at'        => now(),
        ]);

        return response()->json(['success' => true, 'message' => 'Booking berhasil dibatalkan']);
    }
}
