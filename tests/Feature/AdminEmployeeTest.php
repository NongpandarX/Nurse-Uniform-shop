<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Branch;
use App\Models\User;
use Database\Seeders\BranchSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminEmployeeTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $employee;
    protected Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            BranchSeeder::class,
            UserSeeder::class,
        ]);

        $this->admin = User::where('role', Role::ADMIN)->first();
        $this->employee = User::where('role', Role::EMPLOYEE)->first();
        $this->branch = Branch::first();
    }

    public function test_non_admin_cannot_access_employee_management(): void
    {
        // ผู้ใช้ทั่วไปที่ยังไม่ล็อกอิน
        $response = $this->get('/admin/employees');
        $response->assertRedirect('/login');

        // พนักงานประจำสาขา (role: employee)
        $response = $this->actingAs($this->employee)->get('/admin/employees');
        $response->assertForbidden();
    }

    public function test_admin_can_view_employee_list(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/employees');

        $response->assertOk();
        $response->assertSee('จัดการบัญชีพนักงาน');
        $response->assertSee($this->employee->employee_code);
        $response->assertSee($this->employee->name);
    }

    public function test_admin_can_view_create_employee_page(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/employees/create');

        $response->assertOk();
        $response->assertSee('เพิ่มพนักงานใหม่');
        $response->assertSee($this->branch->name);
    }

    public function test_admin_can_create_employee_account_only(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/employees', [
            'employee_code' => 'KKC-999',
            'name' => 'พนักงาน ทดสอบใหม่',
            'phone' => '0899999999',
            'branch_id' => $this->branch->id,
            'password' => 'secret123',
            'role' => 'admin', // ทดสอบพยายามส่ง role: admin
        ]);

        $response->assertRedirect('/admin/employees');
        $response->assertSessionHas('success');

        // ตรวจสอบในฐานข้อมูลว่าต้องถูกบันทึกเป็น role: employee เท่านั้น (ไม่ใช่ admin)
        $newEmployee = User::where('employee_code', 'KKC-999')->first();
        $this->assertNotNull($newEmployee);
        $this->assertEquals(Role::EMPLOYEE, $newEmployee->role);
        $this->assertEquals($this->branch->id, $newEmployee->branch_id);
        $this->assertTrue($newEmployee->is_active);
        $this->assertTrue(Hash::check('secret123', $newEmployee->password));
    }

    public function test_create_employee_validation_fails_without_branch(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/employees', [
            'employee_code' => 'KKC-888',
            'name' => 'ไม่มีสาขา',
            'password' => 'secret123',
            // ขาด branch_id
        ]);

        $response->assertSessionHasErrors(['branch_id']);
        $this->assertDatabaseMissing('users', ['employee_code' => 'KKC-888']);
    }

    public function test_admin_can_update_employee(): void
    {
        $response = $this->actingAs($this->admin)->put("/admin/employees/{$this->employee->id}", [
            'name' => 'ชื่อที่แก้ไขแล้ว',
            'phone' => '0811112222',
            'branch_id' => $this->branch->id,
        ]);

        $response->assertRedirect('/admin/employees');
        $this->assertEquals('ชื่อที่แก้ไขแล้ว', $this->employee->fresh()->name);
        $this->assertEquals('0811112222', $this->employee->fresh()->phone);
        $this->assertEquals(Role::EMPLOYEE, $this->employee->fresh()->role);
    }

    public function test_admin_can_toggle_employee_active_status(): void
    {
        $initialStatus = $this->employee->is_active;

        $response = $this->actingAs($this->admin)->post("/admin/employees/{$this->employee->id}/toggle-active");

        $response->assertRedirect();
        $this->assertEquals(!$initialStatus, $this->employee->fresh()->is_active);
    }

    public function test_admin_can_reset_employee_password(): void
    {
        $response = $this->actingAs($this->admin)->post("/admin/employees/{$this->employee->id}/reset-password", [
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $response->assertRedirect();
        $this->assertTrue(Hash::check('newpassword123', $this->employee->fresh()->password));
    }

    public function test_employee_list_uses_change_password_modal_not_browser_prompt(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/employees')
            ->assertOk()
            ->assertSee('เปลี่ยนรหัสผ่าน')
            ->assertSee('id="changePasswordModal"', false)
            ->assertDontSee('promptResetPassword', false);
    }

    public function test_update_employee_requires_exact_10_digit_phone(): void
    {
        // 11 หลัก (เกิน) ต้องไม่ผ่าน
        $this->actingAs($this->admin)
            ->put("/admin/employees/{$this->employee->id}", [
                'name' => $this->employee->name,
                'phone' => '06584013285',
                'branch_id' => $this->branch->id,
            ])
            ->assertSessionHasErrors(['phone']);

        // 9 หลัก (ขาด) ต้องไม่ผ่าน
        $this->actingAs($this->admin)
            ->put("/admin/employees/{$this->employee->id}", [
                'name' => $this->employee->name,
                'phone' => '065840132',
                'branch_id' => $this->branch->id,
            ])
            ->assertSessionHasErrors(['phone']);

        // ครบ 10 หลัก ผ่านและบันทึกได้
        $this->actingAs($this->admin)
            ->put("/admin/employees/{$this->employee->id}", [
                'name' => $this->employee->name,
                'phone' => '0658401328',
                'branch_id' => $this->branch->id,
            ])
            ->assertRedirect('/admin/employees')
            ->assertSessionHasNoErrors();

        $this->assertEquals('0658401328', $this->employee->fresh()->phone);
    }

    public function test_admin_stock_matrix_has_print_button(): void
    {
        $this->actingAs($this->admin)
            ->get("/admin/stock/branch/{$this->branch->id}")
            ->assertOk()
            ->assertSee('พิมพ์ตารางสต็อก')
            ->assertSee('window.print()', false);
    }

    public function test_admin_can_change_own_password_and_employee_is_forbidden(): void
    {
        // พนักงานเข้าไม่ได้
        $this->actingAs($this->employee)
            ->get('/admin/password')
            ->assertForbidden();

        // แอดมินเปิดหน้าเปลี่ยนรหัสผ่านได้
        $this->actingAs($this->admin)
            ->get('/admin/password')
            ->assertOk()
            ->assertSee('เปลี่ยนรหัสผ่านแอดมิน');

        // รหัสผ่านเดิมผิด -> ปฏิเสธ
        $this->actingAs($this->admin)
            ->put('/admin/password', [
                'current_password' => 'wrong-current',
                'password' => 'newadmin999',
                'password_confirmation' => 'newadmin999',
            ])
            ->assertSessionHasErrors(['current_password']);

        // รหัสผ่านใหม่และยืนยันไม่ตรงกัน -> ปฏิเสธ
        $this->actingAs($this->admin)
            ->put('/admin/password', [
                'current_password' => 'password123',
                'password' => 'newadmin999',
                'password_confirmation' => 'mismatch999',
            ])
            ->assertSessionHasErrors(['password']);

        // ข้อมูลถูกต้อง -> เปลี่ยนรหัสผ่านสำเร็จ
        $this->actingAs($this->admin)
            ->put('/admin/password', [
                'current_password' => 'password123',
                'password' => 'newadmin999',
                'password_confirmation' => 'newadmin999',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('newadmin999', $this->admin->fresh()->password));
    }
}

