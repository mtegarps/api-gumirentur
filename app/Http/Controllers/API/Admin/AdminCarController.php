<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\Car;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class AdminCarController extends Controller
{
    /**
     * @OA\Get(
     *     path="/admin/cars",
     *     tags={"Admin - Cars"},
     *     summary="Daftar semua mobil (admin)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="status",   in="query"),
     *     @OA\Parameter(name="type",     in="query"),
     *     @OA\Parameter(name="search",   in="query"),
     *     @OA\Parameter(name="per_page", in="query"),
     *     @OA\Response(response=200, description="Daftar mobil")
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $query = $request->boolean('include_trashed')
            ? Car::withTrashed()->with('facilities')
            : Car::with('facilities');

        if ($request->filled('status')) $query->where('status', $request->status);
        if ($request->filled('type'))   $query->where('type', $request->type);
        if ($request->filled('search')) $query->search($request->search);

        return response()->json(['success' => true, 'data' => $query->latest()->paginate($request->get('per_page', 15))]);
    }

    /**
     * @OA\Post(
     *     path="/admin/cars",
     *     tags={"Admin - Cars"},
     *     summary="Tambah mobil baru",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(required=true,
     *         @OA\JsonContent(
     *             required={"name","brand","model","year","license_plate","type","transmission","passenger_capacity","price_per_day"},
     *             @OA\Property(property="name",               type="string",  example="Toyota Fortuner 2024"),
     *             @OA\Property(property="brand",              type="string",  example="Toyota"),
     *             @OA\Property(property="model",              type="string",  example="Fortuner"),
     *             @OA\Property(property="year",               type="integer", example=2024),
     *             @OA\Property(property="license_plate",      type="string",  example="B9999XYZ"),
     *             @OA\Property(property="type",               type="string",  example="SUV"),
     *             @OA\Property(property="transmission",       type="string",  example="Automatic"),
     *             @OA\Property(property="passenger_capacity", type="integer", example=7),
     *             @OA\Property(property="price_per_day",      type="number",  example=750000),
     *             @OA\Property(property="color",              type="string"),
     *             @OA\Property(property="fuel_type",          type="string"),
     *             @OA\Property(property="description",        type="string"),
     *             @OA\Property(property="facilities",         type="array", @OA\Items(type="integer"))
     *         )
     *     ),
     *     @OA\Response(response=201, description="Mobil berhasil ditambahkan")
     * )
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name'               => 'required|string|max:255',
            'brand'              => 'required|string',
            'model'              => 'required|string',
            'year'               => 'required|integer|min:1990|max:' . (date('Y') + 1),
            'license_plate'      => 'required|string|unique:cars',
            'type'               => 'required|in:SUV,Sedan,MPV,Hatchback,Van,Pickup',
            'transmission'       => 'required|in:Manual,Automatic',
            'passenger_capacity' => 'required|integer|min:1|max:20',
            'price_per_day'      => 'required|numeric|min:0',
            'driver_price_per_day' => 'nullable|numeric|min:0',
            'color'              => 'nullable|string',
            'fuel_type'          => 'nullable|string',
            'description'        => 'nullable|string',
            'facilities'         => 'nullable|array',
            'facilities.*'       => 'integer|exists:car_facilities,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $car = Car::create($request->except('facilities'));

        if ($request->filled('facilities')) {
            $car->facilities()->sync($request->facilities);
        }

        return response()->json(['success' => true, 'message' => 'Mobil berhasil ditambahkan', 'data' => $car->load('facilities')], 201);
    }

    /**
     * @OA\Get(
     *     path="/admin/cars/{id}",
     *     tags={"Admin - Cars"},
     *     summary="Detail mobil (admin)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true),
     *     @OA\Response(response=200, description="Detail mobil")
     * )
     */
    public function show(int $id): JsonResponse
    {
        $car = Car::withTrashed()->with(['facilities', 'bookings.user', 'reviews'])->findOrFail($id);
        return response()->json(['success' => true, 'data' => $car]);
    }

    /**
     * @OA\Put(
     *     path="/admin/cars/{id}",
     *     tags={"Admin - Cars"},
     *     summary="Update mobil",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true),
     *     @OA\Response(response=200, description="Mobil berhasil diperbarui")
     * )
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $car = Car::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'license_plate' => 'sometimes|string|unique:cars,license_plate,' . $id,
            'price_per_day' => 'sometimes|numeric|min:0',
            'type'          => 'sometimes|in:SUV,Sedan,MPV,Hatchback,Van,Pickup',
            'transmission'  => 'sometimes|in:Manual,Automatic',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $car->update($request->except('facilities'));

        if ($request->has('facilities')) {
            $car->facilities()->sync($request->facilities);
        }

        return response()->json(['success' => true, 'message' => 'Mobil berhasil diperbarui', 'data' => $car->load('facilities')]);
    }

    /**
     * @OA\Delete(
     *     path="/admin/cars/{id}",
     *     tags={"Admin - Cars"},
     *     summary="Hapus mobil",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true),
     *     @OA\Response(response=200, description="Mobil berhasil dihapus")
     * )
     */
    public function destroy(int $id): JsonResponse
    {
        $car = Car::findOrFail($id);

        // Clean up image files from storage
        if (!empty($car->images)) {
            foreach ($car->images as $img) {
                // Only delete local files, not external URLs
                if (!str_starts_with($img, 'http')) {
                    Storage::delete('public/' . $img);
                }
            }
        }

        $car->forceDelete();
        return response()->json(['success' => true, 'message' => 'Mobil berhasil dihapus']);
    }

    /**
     * Remove a specific image from a car
     */
    public function removeImage(Request $request, int $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'image' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $car    = Car::findOrFail($id);
        $images = $car->images ?? [];
        $toRemove = $request->image;

        $images = array_values(array_filter($images, fn($img) => $img !== $toRemove));

        // Delete local file if not a URL
        if (!str_starts_with($toRemove, 'http')) {
            Storage::delete('public/' . $toRemove);
        }

        $car->images        = $images;
        $car->primary_image = $images[0] ?? null;
        $car->save();

        return response()->json(['success' => true, 'message' => 'Foto berhasil dihapus', 'data' => $car]);
    }

    /**
     * @OA\Post(
     *     path="/admin/cars/{id}/upload-images",
     *     tags={"Admin - Cars"},
     *     summary="Upload foto mobil",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true),
     *     @OA\RequestBody(required=true,
     *         @OA\MediaType(mediaType="multipart/form-data",
     *             @OA\Schema(@OA\Property(property="images[]", type="array", @OA\Items(type="string", format="binary")))
     *         )
     *     ),
     *     @OA\Response(response=200, description="Foto berhasil diupload")
     * )
     */
    public function uploadImages(Request $request, int $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'images'     => 'nullable|array',
            'images.*'   => 'image|mimes:jpeg,png,jpg,webp|max:3072',
            'image_urls' => 'nullable|array',
            'image_urls.*' => 'url',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $car       = Car::findOrFail($id);
        $current   = $car->images ?? [];
        $newImages = [];

        // Handle file uploads
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $filename    = time() . '_' . uniqid() . '.' . $image->getClientOriginalExtension();
                $image->storeAs('public/cars', $filename);
                $newImages[] = 'cars/' . $filename;
            }
        }

        // Handle URL images
        if ($request->filled('image_urls')) {
            foreach ($request->image_urls as $url) {
                $newImages[] = $url;
            }
        }

        if (empty($newImages)) {
            return response()->json(['success' => false, 'message' => 'No images provided'], 422);
        }

        $car->images        = array_merge($current, $newImages);
        $car->primary_image = $car->primary_image ?? ($newImages[0] ?? null);
        $car->save();

        return response()->json(['success' => true, 'message' => 'Foto berhasil diupload', 'data' => $car]);
    }

    /**
     * @OA\Post(
     *     path="/admin/cars/{id}/update-status",
     *     tags={"Admin - Cars"},
     *     summary="Update status mobil",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true),
     *     @OA\RequestBody(required=true,
     *         @OA\JsonContent(required={"status"},
     *             @OA\Property(property="status", type="string", example="available")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Status berhasil diperbarui")
     * )
     */
    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:available,booked,maintenance',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $car = Car::findOrFail($id);
        $car->update(['status' => $request->status]);

        return response()->json(['success' => true, 'message' => 'Status mobil diperbarui', 'data' => $car]);
    }

    /**
     * @OA\Post(
     *     path="/admin/cars/{id}/schedule-maintenance",
     *     tags={"Admin - Cars"},
     *     summary="Jadwalkan perawatan mobil",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true),
     *     @OA\RequestBody(required=true,
     *         @OA\JsonContent(required={"maintenance_date"},
     *             @OA\Property(property="maintenance_date", type="string", format="date", example="2024-03-01")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Perawatan dijadwalkan")
     * )
     */
    public function scheduleMaintenance(Request $request, int $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'maintenance_date' => 'required|date|after:today',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $car = Car::findOrFail($id);
        $car->update([
            'next_maintenance_date' => $request->maintenance_date,
            'status'                => 'maintenance',
        ]);

        return response()->json(['success' => true, 'message' => 'Jadwal perawatan berhasil diset', 'data' => $car]);
    }

    /**
     * @OA\Get(
     *     path="/admin/cars/{id}/booking-history",
     *     tags={"Admin - Cars"},
     *     summary="Riwayat booking sebuah mobil",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true),
     *     @OA\Response(response=200, description="Riwayat booking")
     * )
     */
    public function getBookingHistory(int $id): JsonResponse
    {
        $car      = Car::findOrFail($id);
        $bookings = $car->bookings()->with(['user', 'payment'])->latest()->paginate(10);

        return response()->json(['success' => true, 'data' => $bookings]);
    }
}
