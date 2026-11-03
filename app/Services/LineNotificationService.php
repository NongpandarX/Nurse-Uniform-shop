<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class LineNotificationService
{
    protected bool $enabled;
    protected ?string $channelAccessToken;
    protected ?string $groupId;
    protected ?string $webhookUrl;
    protected int $timeout;

    public function __construct()
    {
        $this->enabled = (bool) config('line.enabled', true);
        $this->channelAccessToken = config('line.channel_access_token');
        $this->groupId = config('line.group_id');
        $this->webhookUrl = config('line.webhook_url');
        $this->timeout = (int) config('line.timeout', 10);
    }

    /**
     * ส่งข้อความตัวอักษรเข้า LINE กลุ่ม (รองรับบอทประจำสาขา หรือ fallback ใช้บอทส่วนกลาง)
     */
    public function sendMessage(string $text, ?string $customToken = null, ?string $customGroupId = null): bool
    {
        if (!$this->enabled) {
            return false;
        }

        $token = !empty($customToken) ? $customToken : $this->channelAccessToken;
        $groupId = !empty($customGroupId) ? $customGroupId : $this->groupId;

        // 1. ส่งผ่าน Custom Webhook URL (เช่น Google Apps Script ฟรีไม่จำกัดโควต้า)
        if (!empty($this->webhookUrl) && empty($customToken)) {
            try {
                $response = Http::timeout($this->timeout)->post($this->webhookUrl, [
                    'text' => $text,
                    'message' => $text,
                ]);

                if ($response->successful()) {
                    return true;
                }

                Log::warning('LINE Webhook notification failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
            } catch (\Throwable $e) {
                Log::error('LINE Webhook notification exception: ' . $e->getMessage());
            }
        }

        // 2. ส่งผ่าน LINE Messaging API (Push to Group ID)
        if (!empty($token) && !empty($groupId)) {
            try {
                $response = Http::timeout($this->timeout)
                    ->withToken($token)
                    ->post('https://api.line.me/v2/bot/message/push', [
                        'to' => $groupId,
                        'messages' => [
                            [
                                'type' => 'text',
                                'text' => $text,
                            ],
                        ],
                    ]);

                if ($response->successful()) {
                    return true;
                }

                Log::warning('LINE Messaging API push failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
            } catch (\Throwable $e) {
                Log::error('LINE Messaging API push exception: ' . $e->getMessage());
            }
        }

        return false;
    }

    /**
     * แปลงการแจ้งเตือนจากระบบเป็นข้อความฟอร์แมตสวยงามสำหรับ LINE กลุ่มผู้บริหาร / กลุ่มสาขา
     */
    public function sendAdminAlert(string $type, string $title, string $body, array $data = []): bool
    {
        $nowStr = now()->format('H:i:s น.');
        $dateStr = now()->format('Y-m-d');

        $text = match ($type) {
            'low_stock' => $this->formatLowStockAlert($title, $body, $data, $nowStr),
            'out_of_stock' => $this->formatOutOfStockAlert($title, $body, $data, $nowStr),
            'abnormal_stock_drop' => $this->formatAbnormalDropAlert($title, $body, $data, $nowStr),
            'staff_late' => $this->formatStaffLateAlert($title, $body, $data, $nowStr),
            'shop_closed' => $this->formatShopClosedAlert($title, $body, $data, $nowStr),
            'overdue_closing' => $this->formatOverdueClosingAlert($title, $body, $data, $nowStr),
            'low_stock_digest' => $this->formatLowStockDigestAlert($title, $body, $data, $dateStr, $nowStr),
            default => "📢 [แจ้งเตือนระบบ มินลดา]\n{$title}\n{$body}\n⏰ เวลา: {$nowStr}",
        };

        // ตรวจสอบการตั้งค่า LINE Bot ประจำสาขา (ถ้ามี)
        $branchToken = null;
        $branchGroupId = null;

        if (!empty($data['branch_id'])) {
            $branch = is_object($data['branch_id'])
                ? $data['branch_id']
                : \App\Models\Branch::find($data['branch_id']);

            if ($branch) {
                if (isset($branch->line_notify_enabled) && !$branch->line_notify_enabled) {
                    return false;
                }

                if (!empty($branch->line_channel_access_token) && !empty($branch->line_group_id)) {
                    $branchToken = $branch->line_channel_access_token;
                    $branchGroupId = $branch->line_group_id;
                }
            }
        }

        return $this->sendMessage($text, $branchToken, $branchGroupId);
    }

    /**
     * ฟอร์แมตข้อความ: สินค้าใกล้หมด
     */
    protected function formatLowStockAlert(string $title, string $body, array $data, string $time): string
    {
        $qty = $data['qty'] ?? '-';
        $minQty = $data['min_qty'] ?? '-';

        return "⚠️ [แจ้งเตือน: สินค้าใกล้หมด]\n"
            . "--------------------------------\n"
            . "{$title}\n\n"
            . "📦 จำนวนคงเหลือ: {$qty} ชิ้น\n"
            . "📊 เกณฑ์ขั้นต่ำ: {$minQty} ชิ้น\n"
            . "⏰ เวลา: {$time}";
    }

    /**
     * ฟอร์แมตข้อความ: สินค้าหมดสต็อก
     */
    protected function formatOutOfStockAlert(string $title, string $body, array $data, string $time): string
    {
        return "🚨 [แจ้งเตือนด่วน: สินค้าหมดสต็อก!]\n"
            . "--------------------------------\n"
            . "{$title}\n\n"
            . "📦 สินค้าหมดแล้ว (0 ชิ้น)\n"
            . "❗ กรุณาดำเนินการเติมสต็อกให้สาขาด่วน\n"
            . "⏰ เวลา: {$time}";
    }

    /**
     * ฟอร์แมตข้อความ: สต็อกลดลงผิดปกติ
     */
    protected function formatAbnormalDropAlert(string $title, string $body, array $data, string $time): string
    {
        $dropped = $data['qty_dropped'] ?? '-';
        $percent = isset($data['drop_percent']) ? round($data['drop_percent'], 1) . '%' : '-';
        $before = $data['qty_before'] ?? '-';
        $after = $data['qty_after'] ?? '-';

        return "🔎 [แจ้งเตือน: สต็อกลดลงผิดปกติ]\n"
            . "--------------------------------\n"
            . "{$title}\n\n"
            . "📉 ลดลง: {$dropped} ชิ้น ({$percent})\n"
            . "📊 ยอด: จาก {$before} เหลือ {$after} ชิ้น\n"
            . "⏰ เวลา: {$time}";
    }

    /**
     * ฟอร์แมตข้อความ: พนักงานเข้างานสาย
     */
    protected function formatStaffLateAlert(string $title, string $body, array $data, string $time): string
    {
        $late = $data['late_minutes'] ?? '-';

        return "🕒 [แจ้งเตือน: พนักงานเข้างานสาย]\n"
            . "--------------------------------\n"
            . "{$title}\n\n"
            . "⏱️ สาย: {$late} นาที\n"
            . "⏰ เวลาที่ลงชื่อเข้า: {$time}";
    }

    /**
     * ฟอร์แมตข้อความ: สาขาแจ้งปิดร้านประจำวัน
     */
    protected function formatShopClosedAlert(string $title, string $body, array $data, string $time): string
    {
        $staffPresent = $data['staff_present'] ?? '-';
        $lowStockCount = $data['low_stock_count'] ?? '-';

        return "✅ [แจ้งเตือน: สาขาปิดร้านแล้ว]\n"
            . "--------------------------------\n"
            . "{$title}\n"
            . "{$body}\n\n"
            . "👥 พนักงานเข้างานวันนี้: {$staffPresent} คน\n"
            . "⚠️ สินค้าใกล้หมด/หมด: {$lowStockCount} รายการ\n"
            . "⏰ เวลา: {$time}";
    }

    /**
     * ฟอร์แมตข้อความ: สาขาปิดร้านช้ากว่ากำหนด
     */
    protected function formatOverdueClosingAlert(string $title, string $body, array $data, string $time): string
    {
        $closeTime = $data['close_time'] ?? '-';

        return "❗ [แจ้งเตือน: สาขายังไม่แจ้งปิดร้าน]\n"
            . "--------------------------------\n"
            . "{$title}\n"
            . "{$body}\n\n"
            . "⏰ เวลาปิดทำการปกติ: {$closeTime} น.\n"
            . "⚠️ สถานะ: เลยเวลาปิดมาแล้วกว่า 30 นาที\n"
            . "⏰ เวลาปัจจุบัน: {$time}";
    }

    /**
     * ฟอร์แมตข้อความ: สรุปสินค้าใกล้หมดประจำวัน (09:00)
     */
    protected function formatLowStockDigestAlert(string $title, string $body, array $data, string $date, string $time): string
    {
        $totalCount = $data['total_count'] ?? '-';

        return "📋 [สรุปของใกล้หมดและหมดสต็อกประจำวัน]\n"
            . "--------------------------------\n"
            . "📅 ประจำวันที่: {$date}\n"
            . "📦 สินค้าใกล้หมด/หมด ทั้งหมด: {$totalCount} รายการ\n"
            . "{$body}\n\n"
            . "⏰ เวลาที่สรุป: {$time}";
    }
}

