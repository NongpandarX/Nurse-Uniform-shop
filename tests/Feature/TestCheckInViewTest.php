<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\BranchSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TestCheckInViewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // จำลองเวลาเปิดร้านทำการ (09:05 น.) เพื่อให้ทดสอบเช็คชื่อผ่านได้ทุกช่วงเวลา
        Carbon::setTestNow(Carbon::parse('2026-11-02 09:05:00'));

        $this->seed([
            BranchSeeder::class,
            UserSeeder::class,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow(null);
        parent::tearDown();
    }

    public function test_checkin_page_renders_successfully(): void
    {
        $response = $this->get('/checkin');

        $response->assertOk();
        $response->assertSee('ทดสอบระบบเช็คชื่อเข้า-ออกงาน');
        $response->assertSee('KKC-001');
        $response->assertSee('NMA-001');
    }

    public function test_checkin_page_executes_checkin_successfully(): void
    {
        $branch = Branch::where('code', 'KKC')->first();

        $response = $this->postJson('/checkin/check-in', [
            'employee_code' => 'KKC-001',
            'lat' => $branch->lat,
            'lng' => $branch->lng,
            'accuracy' => 10.0,
            'is_mock' => false,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);

        $this->assertDatabaseHas('attendances', [
            'branch_id' => $branch->id,
        ]);
    }

    public function test_checkin_page_rejects_outside_geofence(): void
    {
        $branch = Branch::where('code', 'KKC')->first();

        // พิกัดห่างออกไป 50 กิโลเมตร
        $response = $this->postJson('/checkin/check-in', [
            'employee_code' => 'KKC-001',
            'lat' => $branch->lat + 0.5,
            'lng' => $branch->lng + 0.5,
            'accuracy' => 10.0,
            'is_mock' => false,
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
        ]);
    }

    public function test_can_set_and_reset_branch_location_for_testing(): void
    {
        $branch = Branch::where('code', 'KKC')->first();

        $response = $this->postJson('/checkin/set-branch-location', [
            'branch_id' => $branch->id,
            'lat' => 16.5000000,
            'lng' => 102.9000000,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);

        $this->assertDatabaseHas('branches', [
            'id' => $branch->id,
            'lat' => 16.5000000,
            'lng' => 102.9000000,
        ]);

        // Reset
        $resetResponse = $this->postJson('/checkin/reset-branch-location', [
            'branch_id' => $branch->id,
        ]);

        $resetResponse->assertOk();
        $this->assertDatabaseHas('branches', [
            'id' => $branch->id,
            'code' => 'KKC',
        ]);
    }

    public function test_pc_accuracy_is_allowed_when_allow_pc_accuracy_is_true(): void
    {
        $branch = Branch::where('code', 'KKC')->first();

        $response = $this->postJson('/checkin/check-in', [
            'employee_code' => 'KKC-001',
            'lat' => $branch->lat,
            'lng' => $branch->lng,
            'accuracy' => 2000.0, // GPS ความแม่นยำต่ำจากคอมพิวเตอร์
            'allow_pc_accuracy' => true,
            'is_mock' => false,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);
    }

    public function test_can_update_max_accuracy_setting(): void
    {
        $response = $this->postJson('/checkin/set-max-accuracy', [
            'max_accuracy' => 100,
        ]);

        $response->assertOk();
        $this->assertEquals(100, (int) Setting::get('max_accuracy_m'));
    }
}
