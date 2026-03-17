<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AdminUserController extends Controller
{
    /**
     * @OA\Get(
     *     path="/admin/users",
     *     tags={"Admin - Users"},
     *     summary="Daftar semua user",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="role",     in="query"),
     *     @OA\Parameter(name="status",   in="query"),
     *     @OA\Parameter(name="search",   in="query"),
     *     @OA\Parameter(name="per_page", in="query"),
     *     @OA\Response(response=200, description="Daftar user")
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $query = User::withTrashed();

        if ($request->filled('role'))   $query->where('role', $request->role);
        if ($request->filled('status')) $query->where('status', $request->status);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(fn($q) => $q->where('name', 'like', "%$s%")->orWhere('email', 'like', "%$s%")->orWhere('phone', 'like', "%$s%"));
        }

        return response()->json(['success' => true, 'data' => $query->latest()->paginate($request->get('per_page', 15))]);
    }

    /**
     * @OA\Get(
     *     path="/admin/users/{id}",
     *     tags={"Admin - Users"},
     *     summary="Detail user",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true),
     *     @OA\Response(response=200, description="Detail user")
     * )
     */
    public function show(int $id): JsonResponse
    {
        $user = User::withCount('bookings')->findOrFail($id);
        return response()->json(['success' => true, 'data' => $user]);
    }

    /**
     * @OA\Post(
     *     path="/admin/users",
     *     tags={"Admin - Users"},
     *     summary="Buat user baru",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(required=true,
     *         @OA\JsonContent(
     *             required={"name","email","password","phone","role"},
     *             @OA\Property(property="name",     type="string"),
     *             @OA\Property(property="email",    type="string"),
     *             @OA\Property(property="password", type="string"),
     *             @OA\Property(property="phone",    type="string"),
     *             @OA\Property(property="role",     type="string", example="user"),
     *             @OA\Property(property="status",   type="string", example="active")
     *         )
     *     ),
     *     @OA\Response(response=201, description="User berhasil dibuat")
     * )
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users',
            'password' => 'required|min:8',
            'phone'    => 'required|string',
            'role'     => 'required|in:admin,user',
            'status'   => 'required|in:active,blocked',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'phone'    => $request->phone,
            'address'  => $request->address,
            'role'     => $request->role,
            'status'   => $request->status,
        ]);

        return response()->json(['success' => true, 'message' => 'User berhasil dibuat', 'data' => $user], 201);
    }

    /**
     * @OA\Put(
     *     path="/admin/users/{id}",
     *     tags={"Admin - Users"},
     *     summary="Update user",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true),
     *     @OA\Response(response=200, description="User diperbarui")
     * )
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'email'    => 'sometimes|email|unique:users,email,' . $id,
            'password' => 'sometimes|min:8',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $data = $request->except('password');
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        return response()->json(['success' => true, 'message' => 'User berhasil diperbarui', 'data' => $user]);
    }

    /**
     * @OA\Delete(
     *     path="/admin/users/{id}",
     *     tags={"Admin - Users"},
     *     summary="Hapus user",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true),
     *     @OA\Response(response=200, description="User dihapus")
     * )
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        if ($request->user()->id === $id) {
            return response()->json(['success' => false, 'message' => 'Tidak dapat menghapus akun sendiri'], 400);
        }

        User::findOrFail($id)->delete();

        return response()->json(['success' => true, 'message' => 'User berhasil dihapus']);
    }

    /**
     * @OA\Post(
     *     path="/admin/users/{id}/block",
     *     tags={"Admin - Users"},
     *     summary="Blokir user",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true),
     *     @OA\Response(response=200, description="User diblokir")
     * )
     */
    public function blockUser(int $id): JsonResponse
    {
        User::findOrFail($id)->update(['status' => 'blocked']);
        return response()->json(['success' => true, 'message' => 'User berhasil diblokir']);
    }

    /**
     * @OA\Post(
     *     path="/admin/users/{id}/unblock",
     *     tags={"Admin - Users"},
     *     summary="Aktifkan kembali user",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true),
     *     @OA\Response(response=200, description="User diaktifkan")
     * )
     */
    public function unblockUser(int $id): JsonResponse
    {
        User::findOrFail($id)->update(['status' => 'active']);
        return response()->json(['success' => true, 'message' => 'User berhasil diaktifkan kembali']);
    }
}
