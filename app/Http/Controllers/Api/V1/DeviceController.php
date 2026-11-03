<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\UserDevice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceController extends Controller
{
    /**
     * ดูสถานะอุปกรณ์ปัจจุบันของตนเอง (§5.1)
     */
    public function current(Request $request): JsonResponse
    {
        $deviceUid = $request->header('X-Device-Uid') ?? $request->input('device_uid');
        $user = $request->user();

        $device = $deviceUid
            ? UserDevice::where('user_id', $user->id)->where('device_uid', $deviceUid)->first()
            : UserDevice::where('user_id', $user->id)->where('is_approved', true)->first();

        return response()->json([
            'device' => $device,
            'is_approved' => (bool) ($device?->is_approved ?? false),
            'status' => $device ? ($device->is_approved ? 'approved' : 'pending') : 'unregistered',
        ]);
    }

    /**
     * ลงทะเบียนเครื่อง / อัปเดต FCM token (§5.1, §5.7)
     */
    public function register(Request $request): JsonResponse
    {
        $request->validate([
            'device_uid' => ['required', 'string', 'max:255'],
            'platform' => ['required', 'in:android,ios'],
            'fcm_token' => ['nullable', 'string'],
        ]);

        $user = $request->user();

        // ค้นหาอุปกรณ์เดิมถ้ามี
        $device = UserDevice::where('user_id', $user->id)
            ->where('device_uid', $request->device_uid)
            ->first();

        if ($device) {
            $device->update([
                'platform' => $request->platform,
                'fcm_token' => $request->fcm_token ?? $device->fcm_token,
                'last_seen_at' => now(),
            ]);
        } else {
            // หากเป็นแอดมิน อนุมัติทันที; หากเป็นพนักงาน ต้องรอแอดมินอนุมัติ (is_approved = false)
            $isApproved = ($user->role === Role::ADMIN);

            $device = UserDevice::create([
                'user_id' => $user->id,
                'device_uid' => $request->device_uid,
                'platform' => $request->platform,
                'fcm_token' => $request->fcm_token,
                'is_approved' => $isApproved,
                'last_seen_at' => now(),
            ]);
        }

        $message = $device->is_approved
            ? 'ลงทะเบียนอุปกรณ์และพร้อมใช้งานเรียบร้อยแล้ว'
            : 'ลงทะเบียนอุปกรณ์เรียบร้อยแล้ว กรุณารอผู้ดูแลระบบอนุมัติอุปกรณ์ก่อนเช็คชื่อ';

        return response()->json([
            'message' => $message,
            'device' => $device,
            'is_approved' => (bool) $device->is_approved,
        ]);
    }

    /**
     * ลบ FCM token / ยกเลิกอุปกรณ์ (§5.1)
     */
    public function destroy(Request $request, string $uid): JsonResponse
    {
        $deleted = $request->user()->devices()->where('device_uid', $uid)->delete();

        return response()->json([
            'message' => $deleted ? 'ยกเลิกอุปกรณ์เรียบร้อยแล้ว' : 'ไม่พบอุปกรณ์ที่ระบุ',
        ]);
    }
}
