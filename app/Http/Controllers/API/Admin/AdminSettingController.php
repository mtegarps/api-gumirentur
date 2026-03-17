<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminSettingController extends Controller
{
    /**
     * @OA\Get(path="/admin/settings", tags={"Admin - Settings"}, summary="Semua pengaturan",
     *     security={{"bearerAuth":{}}}, @OA\Response(response=200, description="Pengaturan") )
     */
    public function index(): JsonResponse
    {
        return response()->json(['success' => true, 'data' => Setting::all()->groupBy('group')]);
    }

    /**
     * @OA\Get(path="/admin/settings/group/{group}", tags={"Admin - Settings"}, summary="Pengaturan berdasarkan grup",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="group", in="path", required=true, description="general|contact|payment|notification"),
     *     @OA\Response(response=200, description="Pengaturan grup") )
     */
    public function getByGroup(string $group): JsonResponse
    {
        return response()->json(['success' => true, 'data' => Setting::where('group', $group)->get()]);
    }

    /**
     * @OA\Get(path="/settings/public", tags={"Settings"}, summary="Pengaturan publik (kontak, info umum)",
     *     @OA\Response(response=200, description="Pengaturan publik") )
     */
    public function getPublicSettings(): JsonResponse
    {
        $settings = Setting::whereIn('group', ['general', 'contact', 'about', 'tours'])->get()->keyBy('key');
        return response()->json(['success' => true, 'data' => $settings]);
    }

    /**
     * @OA\Post(path="/admin/settings/update", tags={"Admin - Settings"}, summary="Update banyak pengaturan sekaligus",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         @OA\Property(property="settings", type="array", @OA\Items(
     *             @OA\Property(property="key",   type="string"),
     *             @OA\Property(property="value", type="string")
     *         ))
     *     )),
     *     @OA\Response(response=200, description="Pengaturan berhasil diperbarui") )
     */
    public function updateSettings(Request $request): JsonResponse
    {
        foreach ($request->settings ?? [] as $item) {
            Setting::set($item['key'], $item['value']);
        }

        return response()->json(['success' => true, 'message' => 'Pengaturan berhasil diperbarui']);
    }

    /**
     * @OA\Post(path="/admin/settings/update-contact", tags={"Admin - Settings"}, summary="Update pengaturan kontak",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         @OA\Property(property="contact_email",     type="string"),
     *         @OA\Property(property="contact_phone",     type="string"),
     *         @OA\Property(property="contact_whatsapp",  type="string"),
     *         @OA\Property(property="contact_address",   type="string")
     *     )),
     *     @OA\Response(response=200, description="Kontak berhasil diperbarui") )
     */
    public function updateContactSettings(Request $request): JsonResponse
    {
        foreach (['contact_email', 'contact_phone', 'contact_whatsapp', 'contact_address'] as $key) {
            if ($request->has($key)) {
                Setting::set($key, $request->$key);
            }
        }

        return response()->json(['success' => true, 'message' => 'Pengaturan kontak berhasil diperbarui']);
    }

    /**
     * @OA\Post(path="/admin/settings/update-payment", tags={"Admin - Settings"}, summary="Update pengaturan pembayaran (rekening bank)",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         @OA\Property(property="bank_name_1",           type="string"),
     *         @OA\Property(property="bank_account_number_1", type="string"),
     *         @OA\Property(property="bank_account_holder_1", type="string"),
     *         @OA\Property(property="bank_name_2",           type="string"),
     *         @OA\Property(property="bank_account_number_2", type="string"),
     *         @OA\Property(property="bank_account_holder_2", type="string")
     *     )),
     *     @OA\Response(response=200, description="Pengaturan pembayaran berhasil diperbarui") )
     */
    public function updatePaymentSettings(Request $request): JsonResponse
    {
        $keys = ['bank_name_1', 'bank_account_number_1', 'bank_account_holder_1', 'bank_name_2', 'bank_account_number_2', 'bank_account_holder_2'];

        foreach ($keys as $key) {
            if ($request->has($key)) {
                Setting::set($key, $request->$key);
            }
        }

        return response()->json(['success' => true, 'message' => 'Pengaturan pembayaran berhasil diperbarui']);
    }

    public function updateAboutSettings(Request $request): JsonResponse
    {
        $keys = [
            'about_tagline', 'about_description', 'about_mission', 'about_vision',
            'about_goals', 'about_works', 'about_stat_years', 'about_stat_clients',
            'about_stat_fleet', 'about_stat_satisfaction', 'about_services',
            'about_city', 'about_city_description',
        ];
        foreach ($keys as $key) {
            if ($request->has($key)) Setting::set($key, $request->$key);
        }
        return response()->json(['success' => true, 'message' => 'Pengaturan about berhasil diperbarui']);
    }

    public function uploadTourImage(Request $request): JsonResponse
    {
        // Support single or multiple images
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'image'    => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
            'images'   => 'nullable|array|max:10',
            'images.*' => 'image|mimes:jpeg,png,jpg,webp|max:3072',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $uploaded = [];

        // Single image
        if ($request->hasFile('image')) {
            $image    = $request->file('image');
            $filename = 'tour_' . time() . '_' . uniqid() . '.' . $image->getClientOriginalExtension();
            $image->storeAs('public/tours', $filename);
            $uploaded[] = ['filename' => $filename, 'url' => '/storage/tours/' . $filename];
        }

        // Multiple images
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $filename = 'tour_' . time() . '_' . uniqid() . '.' . $image->getClientOriginalExtension();
                $image->storeAs('public/tours', $filename);
                $uploaded[] = ['filename' => $filename, 'url' => '/storage/tours/' . $filename];
            }
        }

        if (empty($uploaded)) {
            return response()->json(['success' => false, 'message' => 'No image provided'], 422);
        }

        return response()->json([
            'success' => true,
            'message' => count($uploaded) . ' foto tour berhasil diupload',
            'data'    => count($uploaded) === 1 ? $uploaded[0] : $uploaded,
        ]);
    }

    public function updateToursSettings(Request $request): JsonResponse
    {
        $keys = ['tours_enabled', 'tours_page_title', 'tours_page_description', 'tours_data'];
        foreach ($keys as $key) {
            if ($request->has($key)) Setting::set($key, is_array($request->$key) ? json_encode($request->$key) : $request->$key);
        }
        return response()->json(['success' => true, 'message' => 'Pengaturan tours berhasil diperbarui']);
    }

    public function updateContactPageSettings(Request $request): JsonResponse
    {
        $keys = ['contact_office_address', 'contact_maps_embed', 'contact_hours_weekday', 'contact_hours_weekend', 'contact_emergency'];
        foreach ($keys as $key) {
            if ($request->has($key)) Setting::set($key, $request->$key);
        }
        return response()->json(['success' => true, 'message' => 'Pengaturan contact page berhasil diperbarui']);
    }
}
