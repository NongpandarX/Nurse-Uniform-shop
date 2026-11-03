<?php

namespace App\Console\Commands;

use App\Services\LineNotificationService;
use Illuminate\Console\Command;

class SendLineTestNotification extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'line:test 
                            {--branch= : รหัสหรือ ID สาขา เพื่อทดสอบบอทประจำสาขา}
                            {--message= : ข้อความทดสอบที่ต้องการส่ง}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'ทดสอบส่งข้อความแจ้งเตือนเข้า LINE กลุ่มผู้บริหาร (ฟรี ไม่มีค่าใช้จ่าย)';

    /**
     * Execute the console command.
     */
    public function handle(LineNotificationService $lineService): int
    {
        $branchOpt = $this->option('branch');
        $branch = null;

        if ($branchOpt) {
            $branch = \App\Models\Branch::where('id', $branchOpt)
                ->orWhere('code', $branchOpt)
                ->first();

            if (!$branch) {
                $this->error("ไม่พบสาขาที่ระบุ: {$branchOpt}");
                return Command::FAILURE;
            }

            $this->info("กำลังตรวจสอบการตั้งค่า LINE ประจำสาขา: {$branch->name} ({$branch->code})...");
        } else {
            $this->info('กำลังตรวจสอบการตั้งค่า LINE Notification (ส่วนกลาง)...');
        }

        $enabled = config('line.enabled');
        $token = $branch?->line_channel_access_token ?: config('line.channel_access_token');
        $groupId = $branch?->line_group_id ?: config('line.group_id');
        $webhook = config('line.webhook_url');
        $isBranchCustom = !empty($branch?->line_channel_access_token);

        $this->table(
            ['การตั้งค่า', 'ค่าปัจจุบัน'],
            [
                ['ขอบเขต (Scope)', $branch ? "สาขา {$branch->name}" . ($isBranchCustom ? ' (ใช้บอทเฉพาะสาขา)' : ' (ใช้บอทส่วนกลาง fallback)') : 'ส่วนกลาง (.env)'],
                ['LINE_NOTIFY_ENABLED', $enabled ? 'true (เปิดใช้งาน)' : 'false (ปิด)'],
                ['CHANNEL_ACCESS_TOKEN', !empty($token) ? substr($token, 0, 10) . '...' : 'ไม่ได้ตั้งค่า'],
                ['GROUP_ID', !empty($groupId) ? $groupId : 'ไม่ได้ตั้งค่า'],
                ['WEBHOOK_URL', !empty($webhook) ? substr($webhook, 0, 25) . '...' : 'ไม่ได้ตั้งค่า'],
            ]
        );

        if (empty($webhook) && (empty($token) || empty($groupId))) {
            $this->warn('ยังไม่ได้ระบุ Channel Access Token และ Group ID');
            return Command::FAILURE;
        }

        $customMsg = $this->option('message');
        $scopeName = $branch ? "สาขา {$branch->name}" : "กลุ่มผู้บริหาร";
        $text = $customMsg ?: "🔔 [ทดสอบระบบแจ้งเตือน LINE — {$scopeName}]\n"
            . "--------------------------------\n"
            . "ระบบสามารถเชื่อมต่อและส่งข้อความเข้า LINE {$scopeName} ได้สำเร็จ!\n"
            . ($isBranchCustom ? "🤖 บอท: ประจำสาขา {$branch->name}\n" : "🤖 บอท: ส่วนกลาง\n")
            . "⏰ เวลาทดสอบ: " . now()->format('Y-m-d H:i:s น.') . "\n"
            . "✅ สถานะ: พร้อมรับการแจ้งเตือนอัตโนมัติ";

        $this->info('กำลังส่งข้อความ...');
        $success = $lineService->sendMessage($text, $branch?->line_channel_access_token, $branch?->line_group_id);

        if ($success) {
            $this->info("ส่งข้อความเข้ากลุ่ม LINE ({$scopeName}) เรียบร้อยแล้ว!");
            return Command::SUCCESS;
        } else {
            $this->error('ส่งข้อความไม่สำเร็จ กรุณาตรวจสอบ Token, Group ID หรือ Webhook URL');
            return Command::FAILURE;
        }
    }
}

