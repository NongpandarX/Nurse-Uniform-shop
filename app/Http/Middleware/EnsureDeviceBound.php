<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use App\Models\AttendanceAttempt;
use App\Models\UserDevice;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDeviceBound
{
    /**
     * Handle an incoming request.
     * (§4, §5.1, §5.2: ต้องเป็นเครื่องที่ลงทะเบียนและ admin อนุมัติแล้ว กันเช็คชื่อแทนกัน)
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // ผู้ดูแลระบบ (Admin) ข้ามการตรวจสอบเครื่องได้ทุกกรณี
        if (!$user || $user->role === Role::ADMIN) {
            return $next($request);
        }

        $deviceUid = $request->header('X-Device-Uid') ?? $request->input('device_uid');

        if (!$deviceUid) {
            $this->logAttempt($user, $request, null, 'ไม่ได้ระบุรหัสอุปกรณ์ (X-Device-Uid)');
            return response()->json([
                'message' => 'กรุณาระบุรหัสอุปกรณ์ (X-Device-Uid) ในการร้องขอ',
            ], 422);
        }

        $device = UserDevice::where('user_id', $user->id)
            ->where('device_uid', $deviceUid)
            ->first();

        if (!$device) {
            $this->logAttempt($user, $request, $deviceUid, 'อุปกรณ์นี้ยังไม่ได้ลงทะเบียนในระบบ');
            return response()->json([
                'message' => 'อุปกรณ์นี้ยังไม่ได้ลงทะเบียนในระบบ กรุณาเข้าสู่ระบบใหม่เพื่อผูกอุปกรณ์',
            ], 403);
        }

        if (!$device->is_approved) {
            $this->logAttempt($user, $request, $deviceUid, 'อุปกรณ์นี้กำลังรอการอนุมัติจากผู้ดูแลระบบ');
            return response()->json([
                'message' => 'อุปกรณ์นี้กำลังรอการอนุมัติจากผู้ดูแลระบบ',
            ], 403);
        }

        // อัปเดตเวลาใช้งานล่าสุด
        $device->updateQuietly(['last_seen_at' => now()]);

        return $next($request);
    }

    /**
     * บันทึก Log ประวัติความพยายามที่ไม่ผ่านเกณฑ์ลง attendance_attempts
     */
    protected function logAttempt($user, Request $request, ?string $deviceUid, string $reason): void
    {
        // บันทึกเฉพาะเส้นทางเช็คชื่อเข้า-ออกงาน
        if (!str_contains($request->path(), 'attendance')) {
            return;
        }

        try {
            AttendanceAttempt::create([
                'user_id' => $user->id,
                'branch_id' => $user->branch_id,
                'action' => str_contains($request->path(), 'check-out') ? 'check_out' : 'check_in',
                'lat' => (float) $request->input('lat', 0),
                'lng' => (float) $request->input('lng', 0),
                'accuracy' => (float) $request->input('accuracy', 0),
                'distance_m' => null,
                'reason' => $reason,
                'device_uid' => $deviceUid,
                'ip' => $request->ip(),
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            // ไม่ให้ขัดขวางการตอบกลับ response
        }
    }
}
