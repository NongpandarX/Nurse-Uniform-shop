<?php

namespace Tests\Feature;

use App\Enums\DevicePlatform;
use App\Enums\Role;
use App\Models\AttendanceAttempt;
use App\Models\Branch;
use App\Models\User;
use App\Models\UserDevice;
use Carbon\Carbon;
use Database\Seeders\BranchSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDeviceApprovalTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $employee;
    protected Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-02 09:05:00'));

        $this->seed([
            BranchSeeder::class,
            UserSeeder::class,
        ]);

        $this->admin = User::where('role', Role::ADMIN)->first();
        $this->employee = User::where('employee_code', 'KKC-001')->first();
        $this->branch = Branch::where('code', 'KKC')->first();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow(null);
        parent::tearDown();
    }

    /**
     * 1. ผู้ใช้ทั่วไป/พนักงานไม่สามารถเข้าถึงหน้าจัดการอุปกรณ์ของแอดมินได้
     */
    public function test_non_admin_cannot_access_admin_devices(): void
    {
        // แขกไม่ล็อกอิน
        $this->get(route('admin.devices.index'))
            ->assertRedirect(route('login'));

        // พนักงานล็อกอิน
        $this->actingAs($this->employee)
            ->get(route('admin.devices.index'))
            ->assertForbidden();
    }

    /**
     * 2. แอดมินสามารถดูรายการอุปกรณ์ พร้อมตัวกรองและการค้นหา
     */
    public function test_admin_can_view_devices_list_with_filters(): void
    {
        // สร้างอุปกรณ์ที่รอการอนุมัติเพิ่ม
        UserDevice::create([
            'user_id' => $this->employee->id,
            'device_uid' => 'PENDING-DEV-999',
            'platform' => DevicePlatform::IOS,
            'is_approved' => false,
            'last_seen_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('admin.devices.index'));

        $response->assertOk()
            ->assertSee('อนุมัติและจัดการเครื่องพนักงาน')
            ->assertSee('PENDING-DEV-999')
            ->assertSee($this->employee->name);

        // กรองเฉพาะรออนุมัติ
        $responsePending = $this->actingAs($this->admin)
            ->get(route('admin.devices.index', ['status' => 'pending']));
        $responsePending->assertOk()
            ->assertSee('PENDING-DEV-999');

        // กรองด้วยการค้นหา
        $responseSearch = $this->actingAs($this->admin)
            ->get(route('admin.devices.index', ['q' => 'PENDING-DEV']));
        $responseSearch->assertOk()
            ->assertSee('PENDING-DEV-999');
    }

    /**
     * 3. พนักงานลงทะเบียนเครื่องใหม่ผ่าน API โดยค่าเริ่มต้นต้องรออนุมัติ (is_approved = false)
     */
    public function test_employee_registers_device_defaults_to_unapproved(): void
    {
        $response = $this->actingAs($this->employee, 'sanctum')
            ->postJson('/api/v1/devices', [
                'device_uid' => 'NEW-PHONE-XYZ',
                'platform' => 'android',
                'fcm_token' => 'sample-token-xyz',
            ]);

        $response->assertOk()
            ->assertJson([
                'is_approved' => false,
                'device' => [
                    'device_uid' => 'NEW-PHONE-XYZ',
                    'platform' => 'android',
                    'is_approved' => false,
                ],
            ]);

        $this->assertDatabaseHas('user_devices', [
            'user_id' => $this->employee->id,
            'device_uid' => 'NEW-PHONE-XYZ',
            'is_approved' => false,
        ]);
    }

    /**
     * 4. แอดมินลงทะเบียนเครื่องผ่าน API จะได้รับการอนุมัติอัตโนมัติ (is_approved = true)
     */
    public function test_admin_registers_device_auto_approved(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/devices', [
                'device_uid' => 'ADMIN-PAD-001',
                'platform' => 'ios',
            ]);

        $response->assertOk()
            ->assertJson([
                'is_approved' => true,
                'device' => [
                    'device_uid' => 'ADMIN-PAD-001',
                    'is_approved' => true,
                ],
            ]);
    }

    /**
     * 5. เครื่องที่ยังไม่ได้รับการอนุมัติ ไม่สามารถเช็คชื่อเข้างานได้ (EnsureDeviceBound ปฏิเสธ 403)
     * พร้อมทั้งบันทึก log ลง attendance_attempts
     */
    public function test_unapproved_device_cannot_check_in_and_logs_attempt(): void
    {
        $newDevice = UserDevice::create([
            'user_id' => $this->employee->id,
            'device_uid' => 'UNAPPROVED-DEVICE-01',
            'platform' => DevicePlatform::ANDROID,
            'is_approved' => false,
        ]);

        $response = $this->actingAs($this->employee, 'sanctum')
            ->withHeader('X-Device-Uid', $newDevice->device_uid)
            ->postJson('/api/v1/attendance/check-in', [
                'lat' => $this->branch->lat,
                'lng' => $this->branch->lng,
                'accuracy' => 10.0,
            ]);

        $response->assertStatus(403)
            ->assertJson([
                'message' => 'อุปกรณ์นี้กำลังรอการอนุมัติจากผู้ดูแลระบบ',
            ]);

        // ตรวจสอบว่าบันทึกลง attendance_attempts
        $this->assertDatabaseHas('attendance_attempts', [
            'user_id' => $this->employee->id,
            'device_uid' => $newDevice->device_uid,
            'reason' => 'อุปกรณ์นี้กำลังรอการอนุมัติจากผู้ดูแลระบบ',
        ]);
    }

    /**
     * 6. เครื่องที่ยังไม่ได้ลงทะเบียนในระบบ จะถูกปฏิเสธ 403 และบันทึก attempt
     */
    public function test_unregistered_device_cannot_check_in(): void
    {
        $response = $this->actingAs($this->employee, 'sanctum')
            ->withHeader('X-Device-Uid', 'UNKNOWN-DEVICE-999')
            ->postJson('/api/v1/attendance/check-in', [
                'lat' => $this->branch->lat,
                'lng' => $this->branch->lng,
                'accuracy' => 10.0,
            ]);

        $response->assertStatus(403)
            ->assertJson([
                'message' => 'อุปกรณ์นี้ยังไม่ได้ลงทะเบียนในระบบ กรุณาเข้าสู่ระบบใหม่เพื่อผูกอุปกรณ์',
            ]);

        $this->assertDatabaseHas('attendance_attempts', [
            'user_id' => $this->employee->id,
            'device_uid' => 'UNKNOWN-DEVICE-999',
            'reason' => 'อุปกรณ์นี้ยังไม่ได้ลงทะเบียนในระบบ',
        ]);
    }

    /**
     * 7. หากไม่ส่ง Header X-Device-Uid หรือพารามิเตอร์ device_uid จะถูกปฏิเสธ 422
     */
    public function test_missing_device_uid_header_rejected(): void
    {
        $response = $this->actingAs($this->employee, 'sanctum')
            ->postJson('/api/v1/attendance/check-in', [
                'lat' => $this->branch->lat,
                'lng' => $this->branch->lng,
                'accuracy' => 10.0,
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'กรุณาระบุรหัสอุปกรณ์ (X-Device-Uid) ในการร้องขอ',
            ]);
    }

    /**
     * 8. แอดมินสามารถอนุมัติอุปกรณ์ของพนักงานได้
     */
    public function test_admin_can_approve_device(): void
    {
        $device = UserDevice::create([
            'user_id' => $this->employee->id,
            'device_uid' => 'WAITING-DEVICE',
            'platform' => DevicePlatform::ANDROID,
            'is_approved' => false,
        ]);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.devices.approve', $device->id));

        $response->assertRedirect();
        $this->assertDatabaseHas('user_devices', [
            'id' => $device->id,
            'is_approved' => true,
        ]);
    }

    /**
     * 9. กฎ 1 ผู้ใช้ต่อ 1 เครื่อง: เมื่อแอดมินอนุมัติเครื่องใหม่ เครื่องเก่าของพนักงานคนนั้นจะถูกปลดอนุมัติอัตโนมัติ (§5.2)
     */
    public function test_approving_new_device_revokes_old_device_for_same_employee(): void
    {
        // เครื่องเก่าที่ได้รับอนุมัติอยู่แล้ว
        $oldDevice = UserDevice::where('user_id', $this->employee->id)->where('is_approved', true)->first();
        $this->assertNotNull($oldDevice);

        // พนักงานเปลี่ยนเครื่องใหม่
        $newDevice = UserDevice::create([
            'user_id' => $this->employee->id,
            'device_uid' => 'NEW-DEVICE-PHONE-15',
            'platform' => DevicePlatform::IOS,
            'is_approved' => false,
        ]);

        // แอดมินอนุมัติเครื่องใหม่
        $this->actingAs($this->admin)
            ->post(route('admin.devices.approve', $newDevice->id));

        // เครื่องใหม่ต้องอนุมัติแล้ว
        $this->assertTrue($newDevice->fresh()->is_approved);

        // เครื่องเก่าต้องถูกปลดการอนุมัติ (is_approved = false)
        $this->assertFalse($oldDevice->fresh()->is_approved);
    }

    /**
     * 10. เครื่องที่ได้รับอนุมัติแล้ว สามารถผ่านการตรวจสอบ device.bound และเช็คชื่อได้ตามปกติ
     */
    public function test_approved_device_can_check_in(): void
    {
        $approvedDevice = UserDevice::where('user_id', $this->employee->id)->where('is_approved', true)->first();

        $response = $this->actingAs($this->employee, 'sanctum')
            ->withHeader('X-Device-Uid', $approvedDevice->device_uid)
            ->postJson('/api/v1/attendance/check-in', [
                'lat' => $this->branch->lat,
                'lng' => $this->branch->lng,
                'accuracy' => 10.0,
            ]);

        $response->assertOk()
            ->assertJson([
                'attendance' => [
                    'status' => 'on_time',
                ],
            ]);

        $this->assertDatabaseHas('attendances', [
            'user_id' => $this->employee->id,
            'branch_id' => $this->branch->id,
        ]);
    }

    /**
     * 11. แอดมินสามารถเพิกถอนสิทธิ์อุปกรณ์ได้ (Revoke)
     */
    public function test_admin_can_revoke_device(): void
    {
        $device = UserDevice::where('user_id', $this->employee->id)->where('is_approved', true)->first();

        $response = $this->actingAs($this->admin)
            ->post(route('admin.devices.revoke', $device->id));

        $response->assertRedirect();
        $this->assertFalse($device->fresh()->is_approved);
    }

    /**
     * 12. แอดมินสามารถลบอุปกรณ์ออกจากระบบได้ (Destroy)
     */
    public function test_admin_can_delete_device(): void
    {
        $device = UserDevice::create([
            'user_id' => $this->employee->id,
            'device_uid' => 'OBSOLETE-DEVICE',
            'platform' => DevicePlatform::ANDROID,
            'is_approved' => false,
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.devices.destroy', $device->id));

        $response->assertRedirect();
        $this->assertDatabaseMissing('user_devices', [
            'id' => $device->id,
        ]);
    }

    /**
     * 13. พนักงานสามารถยกเลิก/ลบอุปกรณ์ตนเองผ่าน API (DELETE /api/v1/devices/{uid})
     */
    public function test_employee_can_delete_own_device_via_api(): void
    {
        $device = UserDevice::create([
            'user_id' => $this->employee->id,
            'device_uid' => 'TEMP-PHONE-DELETE',
            'platform' => DevicePlatform::ANDROID,
            'is_approved' => false,
        ]);

        $response = $this->actingAs($this->employee, 'sanctum')
            ->deleteJson('/api/v1/devices/TEMP-PHONE-DELETE');

        $response->assertOk()
            ->assertJson([
                'message' => 'ยกเลิกอุปกรณ์เรียบร้อยแล้ว',
            ]);

        $this->assertDatabaseMissing('user_devices', [
            'id' => $device->id,
        ]);
    }

    /**
     * 14. พนักงานตรวจสอบสถานะอุปกรณ์ปัจจุบันผ่าน API (GET /api/v1/devices/current)
     */
    public function test_employee_can_check_current_device_status_via_api(): void
    {
        $approvedDevice = UserDevice::where('user_id', $this->employee->id)->where('is_approved', true)->first();

        $response = $this->actingAs($this->employee, 'sanctum')
            ->withHeader('X-Device-Uid', $approvedDevice->device_uid)
            ->getJson('/api/v1/devices/current');

        $response->assertOk()
            ->assertJson([
                'is_approved' => true,
                'status' => 'approved',
                'device' => [
                    'device_uid' => $approvedDevice->device_uid,
                ],
            ]);
    }
}

