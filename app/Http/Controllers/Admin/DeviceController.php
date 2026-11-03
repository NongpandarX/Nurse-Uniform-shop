<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\UserDevice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DeviceController extends Controller
{
    /**
     * รายการอุปกรณ์ของพนักงานทั้งหมด (§5.1, §5.2)
     */
    public function index(Request $request): View
    {
        $status = $request->input('status', 'all');
        $branchId = $request->input('branch_id');
        $search = $request->input('q');

        $query = UserDevice::with(['user.branch'])->latest('last_seen_at');

        // กรองตามสถานะการอนุมัติ
        if ($status === 'pending') {
            $query->where('is_approved', false);
        } elseif ($status === 'approved') {
            $query->where('is_approved', true);
        }

        // กรองตามสาขา
        if ($branchId) {
            $query->whereHas('user', function ($q) use ($branchId) {
                $q->where('branch_id', $branchId);
            });
        }

        // ค้นหาตามชื่อพนักงาน, รหัสพนักงาน, หรือ Device UID
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('device_uid', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('employee_code', 'like', "%{$search}%");
                    });
            });
        }

        $devices = $query->paginate(20)->withQueryString();

        // ตัวเลขสรุป
        $stats = [
            'total' => UserDevice::count(),
            'pending' => UserDevice::where('is_approved', false)->count(),
            'approved' => UserDevice::where('is_approved', true)->count(),
        ];

        $branches = Branch::where('is_active', true)->get();

        return view('admin.devices.index', compact('devices', 'stats', 'branches', 'status', 'branchId', 'search'));
    }

    /**
     * อนุมัติอุปกรณ์ของพนักงาน (§5.1, §5.2)
     * กฎ: ผูก 1 user ต่อ 1 เครื่อง หากพนักงานมีเครื่องอื่นที่เคยอนุมัติไว้ ให้ปลดอนุมัติเครื่องเก่าอัตโนมัติ
     */
    public function approve(int $id): RedirectResponse
    {
        $device = UserDevice::with('user')->findOrFail($id);

        DB::transaction(function () use ($device) {
            // ปลดการอนุมัติอุปกรณ์อื่นทั้งหมดของพนักงานคนนี้ก่อน (1 คน ต่อ 1 เครื่อง)
            UserDevice::where('user_id', $device->user_id)
                ->where('id', '!=', $device->id)
                ->update(['is_approved' => false]);

            $device->update([
                'is_approved' => true,
                'last_seen_at' => now(),
            ]);
        });

        $userName = $device->user?->name ?? 'พนักงาน';
        return back()->with('success', "อนุมัติอุปกรณ์ {$device->device_uid} ของ {$userName} เรียบร้อยแล้ว (ผูกใช้งาน 1 เครื่องต่อ 1 บัญชี)");
    }

    /**
     * เพิกถอนสิทธิ์ / ปลดการอนุมัติอุปกรณ์ (§5.1)
     */
    public function revoke(int $id): RedirectResponse
    {
        $device = UserDevice::with('user')->findOrFail($id);
        $device->update(['is_approved' => false]);

        $userName = $device->user?->name ?? 'พนักงาน';
        return back()->with('success', "เพิกถอนสิทธิ์อุปกรณ์ {$device->device_uid} ของ {$userName} เรียบร้อยแล้ว พนักงานจะไม่สามารถเช็คชื่อผ่านอุปกรณ์นี้ได้");
    }

    /**
     * ลบอุปกรณ์ออกจากระบบ (§5.1)
     */
    public function destroy(int $id): RedirectResponse
    {
        $device = UserDevice::findOrFail($id);
        $deviceUid = $device->device_uid;
        $device->delete();

        return back()->with('success', "ลบอุปกรณ์ {$deviceUid} ออกจากระบบเรียบร้อยแล้ว");
    }
}
