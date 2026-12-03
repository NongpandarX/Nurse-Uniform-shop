<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\User;
use App\Services\LineNotificationService;
use App\Services\PushService;
use Database\Seeders\BranchSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LineNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            BranchSeeder::class,
            UserSeeder::class,
        ]);

        $this->admin = User::where('role', 'admin')->first();
        $this->branch = Branch::first();
    }

    /**
     * 1. ข้ามการส่งข้อความเมื่อปิดการใช้งาน (line.enabled = false)
     */
    public function test_line_notification_is_skipped_when_disabled(): void
    {
        Http::fake();

        config([
            'line.enabled' => false,
            'line.channel_access_token' => 'dummy-token',
            'line.group_id' => 'dummy-group-id',
        ]);

        $service = app(LineNotificationService::class);
        $result = $service->sendMessage('ข้อความทดสอบ');

        $this->assertFalse($result);
        Http::assertNothingSent();
    }

    /**
     * 2. ข้ามการส่งข้อความเมื่อไม่มีการระบุ Token, Group ID หรือ Webhook URL
     */
    public function test_line_notification_is_skipped_when_no_credentials(): void
    {
        Http::fake();

        config([
            'line.enabled' => true,
            'line.channel_access_token' => null,
            'line.group_id' => null,
            'line.webhook_url' => null,
        ]);

        $service = app(LineNotificationService::class);
        $result = $service->sendMessage('ข้อความทดสอบ');

        $this->assertFalse($result);
        Http::assertNothingSent();
    }

    /**
     * 3. ส่งข้อความผ่าน LINE Messaging API เข้า Group ID พร้อมแนบ Token
     */
    public function test_line_messaging_api_sends_push_message_to_group(): void
    {
        Http::fake([
            'https://api.line.me/v2/bot/message/push' => Http::response(['message' => 'ok'], 200),
        ]);

        config([
            'line.enabled' => true,
            'line.channel_access_token' => 'test-line-channel-access-token-12345',
            'line.group_id' => 'C1234567890abcdef',
            'line.webhook_url' => null,
        ]);

        $service = app(LineNotificationService::class);
        $result = $service->sendMessage("ทดสอบส่งข้อความเข้ากลุ่มผู้บริหาร");

        $this->assertTrue($result);

        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://api.line.me/v2/bot/message/push'
                && $request->hasHeader('Authorization', 'Bearer test-line-channel-access-token-12345')
                && $request['to'] === 'C1234567890abcdef'
                && $request['messages'][0]['type'] === 'text'
                && str_contains($request['messages'][0]['text'], 'ทดสอบส่งข้อความเข้ากลุ่มผู้บริหาร');
        });
    }

    /**
     * 4. ส่งข้อความผ่าน Custom Webhook URL (เช่น Google Apps Script ฟรีไม่จำกัดโควต้า)
     */
    public function test_line_notification_sends_via_custom_webhook(): void
    {
        Http::fake([
            'https://script.google.com/macros/s/dummy-gas-url/exec' => Http::response(['status' => 'success'], 200),
        ]);

        config([
            'line.enabled' => true,
            'line.channel_access_token' => null,
            'line.group_id' => null,
            'line.webhook_url' => 'https://script.google.com/macros/s/dummy-gas-url/exec',
        ]);

        $service = app(LineNotificationService::class);
        $result = $service->sendMessage("แจ้งเตือนผ่าน Google Apps Script Webhook");

        $this->assertTrue($result);

        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://script.google.com/macros/s/dummy-gas-url/exec'
                && str_contains($request['text'], 'แจ้งเตือนผ่าน Google Apps Script Webhook');
        });
    }

    /**
     * 5. เมื่อ PushService::notifyAdmins ถูกเรียก จะส่งเข้า LINE กลุ่มผู้บริหารอัตโนมัติ
     */
    public function test_push_service_notify_admins_triggers_line_alert(): void
    {
        Http::fake([
            'https://api.line.me/v2/bot/message/push' => Http::response(['message' => 'ok'], 200),
        ]);

        config([
            'line.enabled' => true,
            'line.channel_access_token' => 'dummy-token',
            'line.group_id' => 'dummy-group-id',
        ]);

        $pushService = app(PushService::class);

        // ทดสอบส่งแจ้งเตือนสินค้าใกล้หมด
        $pushService->notifyAdmins(
            type: 'low_stock',
            title: "⚠️ {$this->branch->name}: เสื้อพยาบาล S เหลือ 3 (ขั้นต่ำ 5)",
            body: "สินค้าใกล้หมดที่สาขา {$this->branch->name}",
            data: [
                'type' => 'low_stock',
                'branch_id' => $this->branch->id,
                'qty' => 3,
                'min_qty' => 5,
            ]
        );

        // ตรวจสอบว่ามี HTTP Request ถูกส่งไปที่ LINE API
        Http::assertSent(function (Request $request) {
            $text = $request['messages'][0]['text'] ?? '';
            return str_contains($text, '[แจ้งเตือน: สินค้าใกล้หมด]')
                && str_contains($text, 'จำนวนคงเหลือ: 3 ชิ้น')
                && str_contains($text, 'เกณฑ์ขั้นต่ำ: 5 ชิ้น');
        });
    }

    /**
     * 6. ฟอร์แมตข้อความทุกประเภท (Out of stock, Abnormal drop, Staff late, Shop closed, Overdue closing)
     */
    public function test_formatters_create_structured_messages(): void
    {
        Http::fake([
            'https://api.line.me/v2/bot/message/push' => Http::response(['message' => 'ok'], 200),
        ]);

        config([
            'line.enabled' => true,
            'line.channel_access_token' => 'dummy-token',
            'line.group_id' => 'dummy-group-id',
        ]);

        $lineService = app(LineNotificationService::class);

        // 1. สินค้าหมดสต็อก (Out of stock)
        $lineService->sendAdminAlert('out_of_stock', '🚨 สินค้าหมด', 'เข็มขัด หมดสต็อกแล้ว');

        // 2. สต็อกลดผิดปกติ (Abnormal drop)
        $lineService->sendAdminAlert('abnormal_stock_drop', '🔎 ลดผิดปกติ', 'เทเลอแหลมสั้น', [
            'qty_before' => 20,
            'qty_after' => 6,
            'qty_dropped' => 14,
            'drop_percent' => 70.0,
        ]);

        // 3. เข้างานสาย (Staff late)
        $lineService->sendAdminAlert('staff_late', '🕒 มาสาย', 'สมชาย มาสาย', [
            'late_minutes' => 15,
        ]);

        // 4. แจ้งปิดร้าน (Shop closed)
        $lineService->sendAdminAlert('shop_closed', '✅ ปิดร้านแล้ว', 'ขอนแก่นปิดร้านแล้ว', [
            'staff_present' => 2,
            'low_stock_count' => 3,
        ]);

        // 5. เลยเวลาปิดร้าน (Overdue closing)
        $lineService->sendAdminAlert('overdue_closing', '❗ ยังไม่ปิดร้าน', 'สาขายังไม่แจ้งปิดร้าน', [
            'close_time' => '18:00',
        ]);

        // ตรวจสอบว่าส่งครบทั้ง 5 รายการ
        Http::assertSentCount(5);
    }

    /**
     * 7. คำสั่ง Artisan line:test แจ้งเตือนเมื่อยังไม่ตั้งค่า และทำงานสำเร็จเมื่อตั้งค่าแล้ว
     */
    public function test_line_test_artisan_command(): void
    {
        // เมื่อไม่ได้ตั้งค่า
        config([
            'line.channel_access_token' => null,
            'line.group_id' => null,
            'line.webhook_url' => null,
        ]);

        $this->artisan('line:test')
            ->assertFailed();

        // เมื่อตั้งค่าเรียบร้อย
        Http::fake([
            'https://api.line.me/v2/bot/message/push' => Http::response(['message' => 'ok'], 200),
        ]);

        config([
            'line.enabled' => true,
            'line.channel_access_token' => 'dummy-token',
            'line.group_id' => 'dummy-group-id',
        ]);

        $this->artisan('line:test', ['--message' => 'ข้อความทดสอบจาก CLI'])
            ->assertSuccessful();

        Http::assertSent(function (Request $request) {
            return str_contains($request['messages'][0]['text'], 'ข้อความทดสอบจาก CLI');
        });
    }

    /**
     * 8. เมื่อสาขามีการตั้งค่า LINE Bot เฉพาะสาขา ให้ส่งด้วย Token และ Group ID ของสาขานั้น
     */
    public function test_line_notification_uses_branch_bot_credentials_when_configured(): void
    {
        Http::fake([
            'https://api.line.me/v2/bot/message/push' => Http::response(['message' => 'ok'], 200),
        ]);

        config([
            'line.enabled' => true,
            'line.channel_access_token' => 'global-token',
            'line.group_id' => 'global-group',
        ]);

        $this->branch->update([
            'line_channel_access_token' => 'branch-specific-token-ubn',
            'line_group_id' => 'branch-group-ubn',
            'line_notify_enabled' => true,
        ]);

        $service = app(LineNotificationService::class);
        $result = $service->sendAdminAlert('low_stock', '⚠️ อุบล: เสื้อพยาบาล เหลือ 2', 'ใกล้หมด', [
            'branch_id' => $this->branch->id,
            'qty' => 2,
            'min_qty' => 5,
        ]);

        $this->assertTrue($result);

        // ยืนยันว่าใช้ Token และ Group ID ของสาขา ไม่ใช่ของส่วนกลาง
        Http::assertSent(function (Request $request) {
            return $request->hasHeader('Authorization', 'Bearer branch-specific-token-ubn')
                && $request['to'] === 'branch-group-ubn';
        });
    }

    /**
     * 9. เมื่อสาขายังไม่ได้ตั้งค่าบอทเฉพาะสาขา ให้ fallback ไปใช้บอทส่วนกลางจาก config/env โดยอัตโนมัติ
     */
    public function test_line_notification_falls_back_to_global_bot_when_branch_bot_not_configured(): void
    {
        Http::fake([
            'https://api.line.me/v2/bot/message/push' => Http::response(['message' => 'ok'], 200),
        ]);

        config([
            'line.enabled' => true,
            'line.channel_access_token' => 'global-token-from-env',
            'line.group_id' => 'global-group-from-env',
        ]);

        // สาขานี้ไม่มี bot token / group id เฉพาะ
        $this->branch->update([
            'line_channel_access_token' => null,
            'line_group_id' => null,
            'line_notify_enabled' => true,
        ]);

        $service = app(LineNotificationService::class);
        $result = $service->sendAdminAlert('staff_late', '🕒 อุบล: มาสาย 10 นาที', 'มาสาย', [
            'branch_id' => $this->branch->id,
            'late_minutes' => 10,
        ]);

        $this->assertTrue($result);

        // ยืนยันว่า fallback ไปใช้บอทส่วนกลาง
        Http::assertSent(function (Request $request) {
            return $request->hasHeader('Authorization', 'Bearer global-token-from-env')
                && $request['to'] === 'global-group-from-env';
        });
    }

    /**
     * 10. ทดสอบ Artisan line:test --branch เพื่อทดสอบบอทประจำสาขา
     */
    public function test_line_test_artisan_command_with_branch_option(): void
    {
        Http::fake([
            'https://api.line.me/v2/bot/message/push' => Http::response(['message' => 'ok'], 200),
        ]);

        config([
            'line.enabled' => true,
        ]);

        $this->branch->update([
            'line_channel_access_token' => 'branch-bot-token-999',
            'line_group_id' => 'branch-group-999',
            'line_notify_enabled' => true,
        ]);

        $this->artisan('line:test', [
            '--branch' => $this->branch->id,
            '--message' => 'ทดสอบบอทสาขาอุบล',
        ])->assertSuccessful();

        Http::assertSent(function (Request $request) {
            return $request->hasHeader('Authorization', 'Bearer branch-bot-token-999')
                && $request['to'] === 'branch-group-999'
                && str_contains($request['messages'][0]['text'], 'ทดสอบบอทสาขาอุบล');
        });
    }

    /**
     * 11. โหมดประหยัด (economy): ไม่ยิง LINE ทีละชิ้นตอน low_stock (แต่ยังบันทึก AppNotification ในแดชบอร์ด)
     * และยังส่ง LINE ด่วนตอน out_of_stock กับสรุปประจำวัน low_stock_digest
     */
    public function test_economy_mode_skips_instant_low_stock_line_push_but_keeps_dashboard_and_digest(): void
    {
        Http::fake([
            'https://api.line.me/v2/bot/message/push' => Http::response(['message' => 'ok'], 200),
        ]);

        config([
            'line.enabled' => true,
            'line.channel_access_token' => 'dummy-token',
            'line.group_id' => 'dummy-group-id',
        ]);

        \App\Models\Setting::set('line_alert_mode', 'economy', 'string');
        \App\Models\Setting::set('line_realtime_out_of_stock', 'true', 'boolean');
        \App\Models\Setting::set('line_notify_staff_late', 'false', 'boolean');

        $pushService = app(PushService::class);

        // low_stock -> ต้องเก็บในแดชบอร์ดแต่ไม่ยิง LINE
        $pushService->notifyAdmins('low_stock', '⚠️ ขอนแก่น: เสื้อ M เหลือ 3 (ขั้นต่ำ 3)', 'ใกล้หมด', [
            'branch_id' => $this->branch->id,
            'variant_id' => 101,
            'qty' => 3,
            'min_qty' => 3,
        ]);

        // staff_late -> ปิดไว้ในโหมดประหยัด ไม่ยิง LINE
        $pushService->notifyAdmins('staff_late', '🕒 มาสาย', 'มาสาย 10 นาที', [
            'branch_id' => $this->branch->id,
            'late_minutes' => 10,
        ]);

        Http::assertNothingSent();
        $this->assertDatabaseHas('app_notifications', ['type' => 'low_stock']);
        $this->assertDatabaseHas('app_notifications', ['type' => 'staff_late']);

        // out_of_stock -> ส่ง LINE ด่วนได้
        $pushService->notifyAdmins('out_of_stock', '🚨 ขอนแก่น: เสื้อ M หมดแล้ว', 'หมดสต็อก', [
            'branch_id' => $this->branch->id,
            'variant_id' => 101,
            'qty' => 0,
        ]);

        // low_stock_digest -> ส่ง LINE สรุปรายวัน 1 ข้อความได้
        $pushService->notifyAdmins('low_stock_digest', '📋 ใกล้หมด 2 รายการ', 'รายละเอียด', [
            'total_count' => 2,
            'out_of_stock_count' => 1,
            'low_stock_count' => 1,
        ]);

        Http::assertSentCount(2);
    }

    /**
     * 12. โหมดประหยัดสูงสุด (digest_only): ปิด push รายชิ้นทั้งหมด ส่งเฉพาะสรุปรายวัน (1 ข้อความ/วัน)
     */
    public function test_digest_only_mode_sends_only_daily_digest(): void
    {
        Http::fake([
            'https://api.line.me/v2/bot/message/push' => Http::response(['message' => 'ok'], 200),
        ]);

        config([
            'line.enabled' => true,
            'line.channel_access_token' => 'dummy-token',
            'line.group_id' => 'dummy-group-id',
        ]);

        \App\Models\Setting::set('line_alert_mode', 'digest_only', 'string');
        \App\Models\Setting::set('line_notify_overdue_closing', 'false', 'boolean');

        $lineService = app(LineNotificationService::class);

        $this->assertFalse($lineService->sendAdminAlert('low_stock', 'ใกล้หมด', 'body'));
        $this->assertFalse($lineService->sendAdminAlert('out_of_stock', 'หมดสต็อก', 'body'));
        $this->assertFalse($lineService->sendAdminAlert('abnormal_stock_drop', 'ลดผิดปกติ', 'body'));
        $this->assertFalse($lineService->sendAdminAlert('shop_closed', 'ปิดร้าน', 'body'));
        Http::assertNothingSent();

        $this->assertTrue($lineService->sendAdminAlert('low_stock_digest', '📋 ใกล้หมด 3 รายการ', 'สรุปรายวัน', [
            'total_count' => 3,
            'out_of_stock_count' => 1,
            'low_stock_count' => 2,
        ]));
        Http::assertSentCount(1);
    }

    /**
     * 13. ระบบ Cooldown กันส่งซ้ำสินค้าเดิม และ Daily Quota Cap กันเกินโควต้า LINE รายวัน
     */
    public function test_cooldown_and_daily_quota_cap_protect_line_tokens(): void
    {
        Http::fake([
            'https://api.line.me/v2/bot/message/push' => Http::response(['message' => 'ok'], 200),
        ]);

        config([
            'line.enabled' => true,
            'line.channel_access_token' => 'dummy-token',
            'line.group_id' => 'dummy-group-id',
        ]);

        \Illuminate\Support\Facades\Cache::flush();
        \App\Models\Setting::set('line_alert_mode', 'economy', 'string');
        \App\Models\Setting::set('line_realtime_out_of_stock', 'true', 'boolean');
        \App\Models\Setting::set('line_alert_cooldown_hours', '24', 'int');
        \App\Models\Setting::set('line_daily_quota_limit', '2', 'int');

        $lineService = app(LineNotificationService::class);

        // ชิ้นที่ 1 ครั้งแรก -> ส่งผ่าน (1/2)
        $this->assertTrue($lineService->sendAdminAlert('out_of_stock', 'หมด 1', 'body', [
            'branch_id' => $this->branch->id,
            'variant_id' => 501,
        ]));

        // ชิ้นที่ 1 ซ้ำภายใน 24 ชม. -> ติด Cooldown ไม่ส่งซ้ำ
        $this->assertFalse($lineService->sendAdminAlert('out_of_stock', 'หมด 1 ซ้ำ', 'body', [
            'branch_id' => $this->branch->id,
            'variant_id' => 501,
        ]));

        // ชิ้นที่ 2 -> ส่งผ่าน (2/2 เต็มเพดานรายวัน)
        $this->assertTrue($lineService->sendAdminAlert('out_of_stock', 'หมด 2', 'body', [
            'branch_id' => $this->branch->id,
            'variant_id' => 502,
        ]));

        // ชิ้นที่ 3 -> เกินเพดานรายวัน (2/2) ถูกบล็อกไม่ให้กินโควต้าเพิ่ม
        $this->assertFalse($lineService->sendAdminAlert('out_of_stock', 'หมด 3', 'body', [
            'branch_id' => $this->branch->id,
            'variant_id' => 503,
        ]));

        // แต่สรุปรายวัน low_stock_digest ยังส่งได้เสมอ (ไม่ถูกบล็อกโดยเพดานรายวัน)
        $this->assertTrue($lineService->sendAdminAlert('low_stock_digest', '📋 สรุปประจำวัน', 'body', [
            'total_count' => 3,
        ]));

        Http::assertSentCount(3);
    }
}

