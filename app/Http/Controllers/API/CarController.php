<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Car;
use App\Models\CarFacility;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CarController extends Controller
{
    /**
     * @OA\Get(
     *     path="/cars",
     *     tags={"Cars"},
     *     summary="Daftar mobil dengan filter",
     *     @OA\Parameter(name="type",        in="query", description="SUV|Sedan|MPV|Hatchback|Van|Pickup"),
     *     @OA\Parameter(name="transmission", in="query", description="Manual|Automatic"),
     *     @OA\Parameter(name="min_price",    in="query", description="Harga minimum per hari"),
     *     @OA\Parameter(name="max_price",    in="query", description="Harga maksimum per hari"),
     *     @OA\Parameter(name="capacity",     in="query", description="Kapasitas minimum penumpang"),
     *     @OA\Parameter(name="search",       in="query", description="Cari nama/brand/model"),
     *     @OA\Parameter(name="pickup_date",  in="query", description="Tanggal pickup (Y-m-d)"),
     *     @OA\Parameter(name="return_date",  in="query", description="Tanggal return (Y-m-d)"),
     *     @OA\Parameter(name="sort",         in="query", description="price_asc|price_desc|rating|newest"),
     *     @OA\Parameter(name="per_page",     in="query", description="Item per halaman"),
     *     @OA\Response(response=200, description="Daftar mobil berhasil diambil")
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $query = Car::with(['facilities', 'approvedReviews']);

        if ($request->filled('type'))         $query->ofType($request->type);
        if ($request->filled('transmission')) $query->withTransmission($request->transmission);
        if ($request->filled('capacity'))     $query->withCapacity((int) $request->capacity);
        if ($request->filled('search'))       $query->search($request->search);

        if ($request->filled('min_price') && $request->filled('max_price')) {
            $query->priceBetween((float) $request->min_price, (float) $request->max_price);
        }

        // Filter berdasarkan ketersediaan tanggal
        if ($request->filled('pickup_date') && $request->filled('return_date')) {
            $pickup = Carbon::parse($request->pickup_date);
            $return = Carbon::parse($request->return_date);

            $query->where('status', 'available')
                  ->whereDoesntHave('bookings', function ($q) use ($pickup, $return) {
                      $q->whereIn('status', ['confirmed', 'ongoing'])
                        ->where(function ($q2) use ($pickup, $return) {
                            $q2->whereBetween('pickup_date', [$pickup, $return])
                               ->orWhereBetween('return_date', [$pickup, $return])
                               ->orWhere(function ($q3) use ($pickup, $return) {
                                   $q3->where('pickup_date', '<=', $pickup)
                                      ->where('return_date', '>=', $return);
                               });
                        });
                  });
        } else {
            $query->where('status', 'available');
        }

        switch ($request->get('sort', 'newest')) {
            case 'price_asc':  $query->orderBy('price_per_day', 'asc');  break;
            case 'price_desc': $query->orderBy('price_per_day', 'desc'); break;
            case 'rating':     $query->orderBy('rating', 'desc');        break;
            default:           $query->orderBy('created_at', 'desc');    break;
        }

        return response()->json(['success' => true, 'data' => $query->paginate((int) $request->get('per_page', 10))]);
    }

    /**
     * @OA\Get(
     *     path="/cars/{id}",
     *     tags={"Cars"},
     *     summary="Detail mobil",
     *     @OA\Parameter(name="id", in="path", required=true),
     *     @OA\Response(response=200, description="Detail mobil"),
     *     @OA\Response(response=404, description="Mobil tidak ditemukan")
     * )
     */
    public function show(int $id): JsonResponse
    {
        $car = Car::with(['facilities', 'approvedReviews.user'])->find($id);

        if (!$car) {
            return response()->json(['success' => false, 'message' => 'Mobil tidak ditemukan'], 404);
        }

        return response()->json(['success' => true, 'data' => $car]);
    }

    /**
     * @OA\Get(
     *     path="/cars/{id}/availability",
     *     tags={"Cars"},
     *     summary="Cek ketersediaan mobil pada tanggal tertentu",
     *     @OA\Parameter(name="id",          in="path",  required=true),
     *     @OA\Parameter(name="pickup_date", in="query", required=true, description="Y-m-d"),
     *     @OA\Parameter(name="return_date", in="query", required=true, description="Y-m-d"),
     *     @OA\Response(response=200, description="Hasil cek ketersediaan")
     * )
     */
    public function checkAvailability(Request $request, int $id): JsonResponse
    {
        $car = Car::find($id);
        if (!$car) {
            return response()->json(['success' => false, 'message' => 'Mobil tidak ditemukan'], 404);
        }

        $pickup = Carbon::parse($request->pickup_date);
        $return = Carbon::parse($request->return_date);

        return response()->json([
            'success' => true,
            'data'    => [
                'car_id'       => $car->id,
                'car_name'     => $car->name,
                'is_available' => $car->isAvailableOn($pickup, $return),
                'status'       => $car->status,
                'pickup_date'  => $pickup->format('Y-m-d'),
                'return_date'  => $return->format('Y-m-d'),
            ],
        ]);
    }

    /**
     * @OA\Post(
     *     path="/cars/check-availability",
     *     tags={"Cars"},
     *     summary="Cek ketersediaan banyak mobil sekaligus",
     *     @OA\RequestBody(required=true,
     *         @OA\JsonContent(
     *             required={"pickup_date","return_date"},
     *             @OA\Property(property="car_ids",     type="array", @OA\Items(type="integer")),
     *             @OA\Property(property="pickup_date", type="string", format="date"),
     *             @OA\Property(property="return_date", type="string", format="date")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Hasil cek ketersediaan")
     * )
     */
    public function checkMultipleAvailability(Request $request): JsonResponse
    {
        $pickup = Carbon::parse($request->pickup_date);
        $return = Carbon::parse($request->return_date);

        $query = Car::query();
        if ($request->filled('car_ids')) {
            $query->whereIn('id', $request->car_ids);
        }

        $results = $query->get()->map(fn($car) => [
            'car_id'       => $car->id,
            'car_name'     => $car->name,
            'is_available' => $car->isAvailableOn($pickup, $return),
            'status'       => $car->status,
        ]);

        return response()->json(['success' => true, 'data' => $results]);
    }

    /**
     * @OA\Get(
     *     path="/cars/{id}/unavailable-dates",
     *     tags={"Cars"},
     *     summary="Tanggal-tanggal yang tidak tersedia untuk mobil ini",
     *     @OA\Parameter(name="id", in="path", required=true),
     *     @OA\Response(response=200, description="Daftar tanggal tidak tersedia")
     * )
     */
    public function getUnavailableDates(int $id): JsonResponse
    {
        $car = Car::find($id);
        if (!$car) {
            return response()->json(['success' => false, 'message' => 'Mobil tidak ditemukan'], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => ['car_id' => $car->id, 'car_name' => $car->name, 'unavailable_dates' => $car->getUnavailableDates()],
        ]);
    }

    /**
     * @OA\Get(
     *     path="/facilities",
     *     tags={"Facilities"},
     *     summary="Daftar semua fasilitas tambahan",
     *     @OA\Response(response=200, description="Daftar fasilitas")
     * )
     */
    public function getFacilities(): JsonResponse
    {
        return response()->json(['success' => true, 'data' => CarFacility::where('is_active', true)->get()]);
    }
}
