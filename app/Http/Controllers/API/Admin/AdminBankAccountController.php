<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AdminBankAccountController extends Controller
{
    public function index(): JsonResponse
    {
        $accounts = BankAccount::orderBy('sort_order')->orderBy('id')->get();
        return response()->json(['success' => true, 'data' => $accounts]);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'bank_name'      => 'required|string|max:100',
            'account_number' => 'required|string|max:50',
            'account_holder' => 'required|string|max:255',
            'bank_logo'      => 'nullable|string|max:255',
            'is_active'      => 'boolean',
            'sort_order'     => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $data = $request->only(['bank_name', 'account_number', 'account_holder', 'bank_logo', 'is_active', 'sort_order']);
        if (!isset($data['sort_order'])) {
            $data['sort_order'] = BankAccount::max('sort_order') + 1;
        }

        $account = BankAccount::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Rekening bank berhasil ditambahkan',
            'data'    => $account
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $account = BankAccount::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'bank_name'      => 'sometimes|string|max:100',
            'account_number' => 'sometimes|string|max:50',
            'account_holder' => 'sometimes|string|max:255',
            'bank_logo'      => 'nullable|string|max:255',
            'is_active'      => 'boolean',
            'sort_order'     => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $account->update($request->only(['bank_name', 'account_number', 'account_holder', 'bank_logo', 'is_active', 'sort_order']));

        return response()->json([
            'success' => true,
            'message' => 'Rekening bank berhasil diperbarui',
            'data'    => $account
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        BankAccount::findOrFail($id)->delete();
        return response()->json(['success' => true, 'message' => 'Rekening bank berhasil dihapus']);
    }

    public function toggleStatus(int $id): JsonResponse
    {
        $account = BankAccount::findOrFail($id);
        $account->update(['is_active' => !$account->is_active]);

        return response()->json([
            'success' => true,
            'message' => 'Status rekening berhasil diubah',
            'data'    => $account
        ]);
    }

    // Public endpoint - used by payment page
    public function getActive(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => BankAccount::where('is_active', true)->orderBy('sort_order')->get()
        ]);
    }
}
