<?php

namespace App\Http\Controllers\Web;

use App\Enums\AttendanceStatus;
use App\Enums\Role;
use App\Exceptions\AlreadyCheckedInException;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Setting;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\GeofenceService;
use App\Support\Geo;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TestCheckInController extends Controller
{
    public function __construct(
        protected AttendanceService $attendanceService,
        protected GeofenceService $geofenceService
    ) {}

    /**
     * หน้าทดสอบเช็คชื่อเข้า-ออกงานด้วย GPS จริงของอุปกรณ์
     */
    public function index(): View
    {
        $branches = Branch::where('is_active', true)->get();
        $employees = User::where('role', Role::EMPLOYEE)
            ->where('is_active', true)
            ->with('branch')
            ->get();

        $admins = User::where('role', Role::ADMIN)->get();

        $today = now()->toDateString();
        $recentAttendances = Attendance::withoutGlobalScopes()
            ->with(['user', 'branch'])
            ->where('work_date', $today)
            ->latest('id')
            ->take(10)
            ->get();

        $maxAccuracy = (float) Setting::get('max_accuracy_m', 40);

        return view('test-checkin', compact('branches', 'employees', 'admins', 'recentAttendances', 'today', 'maxAccuracy'));
    }

    /**
     * เช็คชื่อเข้างาน (Check In) ด้วยพิกัดจริงจากอุปกรณ์
     */
    public function checkIn(Request $request): JsonResponse
    {
        $request->validate([
            'employee_code' => ['required', 'string'],
            'lat' => ['required', 'numeric'],
            'lng' => ['required', 'numeric'],
            'accuracy' => ['required', 'numeric'],
        ]);

        $user = User::where('employee_code', $request->employee_code)->first();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'ไม่พบรหัสพนักงานนี้ในระบบ'], 404);
        }

        $branch = $user->branch;
        if (!$branch && $user->role !== Role::ADMIN) {
            return response()->json(['success' => false, 'message' => 'พนักงานคนนี้ยังไม่ได้ผูกสาขา'], 422);
        }

        // ตรวจสอบวันหยุดสาขา (เช่น เชียงใหม่หยุดวันอาทิตย์)
        if ($branch) {
            $todayWeekday = now()->dayOfWeek;
            $closedWeekdays = $branch->closed_weekdays ?? [];
            if (is_array($closedWeekdays) && in_array($todayWeekday, $closedWeekdays, true)) {
                return response()->json([
                    'success' => false,
                    'message' => "วันนี้เป็นวันหยุดทำการของสาขา ({$branch->name})",
                ], 403);
            }
        }

        $lat = (float) $request->lat;
        $lng = (float) $request->lng;
        $accuracy = (float) $request->accuracy;
        $isMock = (bool) $request->input('is_mock', false);
        $allowPcAccuracy = (bool) $request->input('allow_pc_accuracy', false);

        // หากเปิดโหมดทดสอบบนคอมพิวเตอร์ และ Accuracy เกินเกณฑ์ ให้ปรับให้ผ่านเกณฑ์ตรวจสอบเฉพาะการทดสอบ
        $evalAccuracy = $accuracy;
        if ($allowPcAccuracy) {
            $maxAllowed = (float) Setting::get('max_accuracy_m', 40);
            if ($evalAccuracy > $maxAllowed) {
                $evalAccuracy = $maxAllowed;
            }
        }

        // 1. ตรวจสอบ Geofence จากพิกัดจริง
        $geoResult = $this->geofenceService->validate(
            $user,
            $branch,
            $lat,
            $lng,
            $evalAccuracy,
            $isMock,
            'DEVICE-' . $user->employee_code,
            $request->ip(),
            'attendance-check-in'
        );

        if (!$geoResult['allowed']) {
            return response()->json([
                'success' => false,
                'message' => $geoResult['message'],
                'distance_m' => $geoResult['distance_m'],
                'real_lat' => $lat,
                'real_lng' => $lng,
            ], 422);
        }

        // 2. บันทึกเข้างานผ่าน AttendanceService
        try {
            $geoData = [
                'lat' => $lat,
                'lng' => $lng,
                'accuracy' => $accuracy,
                'calculated_distance_m' => $geoResult['distance_m'],
            ];

            $attendance = $this->attendanceService->checkIn($user, $geoData);

            $statusText = match ($attendance->status) {
                AttendanceStatus::ON_TIME => 'ตรงเวลา',
                AttendanceStatus::LATE => "สาย {$attendance->late_minutes} นาที",
                default => $attendance->status->value,
            };

            return response()->json([
                'success' => true,
                'message' => "บันทึกเวลาเข้างานสำเร็จ! (สถานะ: {$statusText})",
                'attendance' => $attendance->load('branch'),
                'distance_m' => $geoResult['distance_m'],
            ]);
        } catch (AlreadyCheckedInException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 409);
        } catch (ValidationException $e) {
            $errors = collect($e->errors())->flatten()->implode(' ');
            return response()->json([
                'success' => false,
                'message' => $errors,
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * เช็คชื่อออกงาน (Check Out) ด้วยพิกัดจริงจากอุปกรณ์
     */
    public function checkOut(Request $request): JsonResponse
    {
        $request->validate([
            'employee_code' => ['required', 'string'],
            'lat' => ['required', 'numeric'],
            'lng' => ['required', 'numeric'],
            'accuracy' => ['required', 'numeric'],
            'note' => ['nullable', 'string'],
        ]);

        $user = User::where('employee_code', $request->employee_code)->first();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'ไม่พบรหัสพนักงานนี้ในระบบ'], 404);
        }

        $branch = $user->branch;
        $lat = (float) $request->lat;
        $lng = (float) $request->lng;
        $accuracy = (float) $request->accuracy;
        $allowPcAccuracy = (bool) $request->input('allow_pc_accuracy', false);

        $evalAccuracy = $accuracy;
        if ($allowPcAccuracy) {
            $maxAllowed = (float) Setting::get('max_accuracy_m', 40);
            if ($evalAccuracy > $maxAllowed) {
                $evalAccuracy = $maxAllowed;
            }
        }

        // 1. ตรวจสอบ Geofence จากพิกัดจริง
        $geoResult = $this->geofenceService->validate(
            $user,
            $branch,
            $lat,
            $lng,
            $evalAccuracy,
            false,
            'DEVICE-' . $user->employee_code,
            $request->ip(),
            'attendance-check-out'
        );

        if (!$geoResult['allowed']) {
            return response()->json([
                'success' => false,
                'message' => $geoResult['message'],
                'distance_m' => $geoResult['distance_m'],
            ], 422);
        }

        // 2. บันทึกออกงานผ่าน AttendanceService
        try {
            $geoData = [
                'lat' => $lat,
                'lng' => $lng,
                'accuracy' => $accuracy,
                'calculated_distance_m' => $geoResult['distance_m'],
                'note' => $request->input('note'),
            ];

            $attendance = $this->attendanceService->checkOut($user, $geoData);

            $statusText = match ($attendance->status) {
                AttendanceStatus::ON_TIME => 'ตรงเวลา',
                AttendanceStatus::LATE => "สาย ({$attendance->late_minutes} น.)",
                AttendanceStatus::EARLY_LEAVE => 'ออกก่อนเวลา',
                default => $attendance->status->value,
            };

            return response()->json([
                'success' => true,
                'message' => "บันทึกเวลาออกงานสำเร็จ! (สถานะ: {$statusText})",
                'attendance' => $attendance->load('branch'),
                'distance_m' => $geoResult['distance_m'],
            ]);
        } catch (ValidationException $e) {
            $errors = collect($e->errors())->flatten()->implode(' ');
            return response()->json([
                'success' => false,
                'message' => $errors,
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * อัปเดตพิกัดสาขาให้ตรงกับตำแหน่งปัจจุบันของผู้ใช้ (เพื่อทดสอบการเข้างานจริงจากจุดที่อยู่ปัจจุบัน)
     */
    public function setBranchLocation(Request $request): JsonResponse
    {
        $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'lat' => ['required', 'numeric'],
            'lng' => ['required', 'numeric'],
        ]);

        $branch = Branch::findOrFail($request->branch_id);
        $branch->update([
            'lat' => $request->lat,
            'lng' => $request->lng,
        ]);

        return response()->json([
            'success' => true,
            'message' => "อัปเดตพิกัดสาขา {$branch->name} ให้ตรงกับตำแหน่งจริงของคุณเรียบร้อยแล้ว",
            'branch' => $branch,
        ]);
    }

    /**
     * คืนค่าพิกัดสาขากลับเป็นพิกัดหน้าร้านทางการเดิม
     */
    public function resetBranchLocation(Request $request): JsonResponse
    {
        $officialCoordinates = [
            'KKC' => ['lat' => 16.4390693, 'lng' => 102.8277712],
            'NMA' => ['lat' => 14.9887613, 'lng' => 102.1046383],
            'UBP' => ['lat' => 15.2357186, 'lng' => 104.8677354],
            'CNX1' => ['lat' => 18.8536451, 'lng' => 98.9686832],
        ];

        $branch = Branch::findOrFail($request->branch_id);
        if (isset($officialCoordinates[$branch->code])) {
            $branch->update($officialCoordinates[$branch->code]);
        }

        return response()->json([
            'success' => true,
            'message' => "รีเซ็ตพิกัดสาขา {$branch->name} กลับเป็นพิกัดหน้าร้านทางการแล้ว",
            'branch' => $branch,
        ]);
    }

    /**
     * ปรับเกณฑ์ความแม่นยำ GPS สูงสุดที่ยอมรับได้ในระบบ (max_accuracy_m)
     */
    public function setMaxAccuracy(Request $request): JsonResponse
    {
        $request->validate([
            'max_accuracy' => ['required', 'numeric', 'min:10', 'max:500'],
        ]);

        $max = (int) $request->max_accuracy;
        Setting::set('max_accuracy_m', $max, 'int', 'ค่าความคลาดเคลื่อน GPS สูงสุดที่ยอมรับได้ (เมตร)');

        return response()->json([
            'success' => true,
            'message' => "ปรับเกณฑ์ความแม่นยำสูงสุด (max_accuracy_m) เป็น {$max} เมตรเรียบร้อยแล้ว",
            'max_accuracy' => $max,
        ]);
    }
}
