<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\CarFacility;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AdminFacilityController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = CarFacility::query();

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }
        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        return response()->json([
            'success' => true,
            'data' => $query->latest()->paginate($request->get('per_page', 20))
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
            'price'       => 'required|numeric|min:0',
            'icon'        => 'nullable|string|max:100',
            'is_active'   => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $facility = CarFacility::create($request->only(['name', 'description', 'price', 'icon', 'is_active']));

        return response()->json([
            'success' => true,
            'message' => 'Fasilitas berhasil ditambahkan',
            'data'    => $facility
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $facility = CarFacility::findOrFail($id);
        return response()->json(['success' => true, 'data' => $facility]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $facility = CarFacility::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name'        => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'price'       => 'sometimes|numeric|min:0',
            'icon'        => 'nullable|string|max:100',
            'is_active'   => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $facility->update($request->only(['name', 'description', 'price', 'icon', 'is_active']));

        return response()->json([
            'success' => true,
            'message' => 'Fasilitas berhasil diperbarui',
            'data'    => $facility
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $facility = CarFacility::findOrFail($id);

        // Check if facility is linked to any cars
        if ($facility->cars()->count() > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Fasilitas tidak bisa dihapus karena masih digunakan oleh ' . $facility->cars()->count() . ' mobil'
            ], 422);
        }

        $facility->delete();

        return response()->json(['success' => true, 'message' => 'Fasilitas berhasil dihapus']);
    }

    public function toggleStatus(int $id): JsonResponse
    {
        $facility = CarFacility::findOrFail($id);
        $facility->update(['is_active' => !$facility->is_active]);

        return response()->json([
            'success' => true,
            'message' => 'Status fasilitas berhasil diubah',
            'data'    => $facility
        ]);
    }
}
