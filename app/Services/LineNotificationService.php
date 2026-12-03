<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class LineNotificationService
{
    public const MODE_ECONOMY = 'economy';
    public const MODE_DIGEST_ONLY = 'digest_only';
    public const MODE_REALTIME = 'realtime';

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
     * ตรวจสอบจำนวนข้อความ LINE ที่ส่งไปแล้ววันนี้
     */
    public function getTodaySentCount(): int
    {
        return (int) $this->safeCacheGet($this->todayQuotaCacheKey(), 0);
    }

    /**
     * ดึงสถานะโควต้าและนโยบายการส่ง LINE ปัจจุบันสำหรับแสดงผลบนหน้าตั้งค่า
     */
    public function getQuotaStatus(): array
    {
        $mode = (string) Setting::get('line_alert_mode', self::MODE_ECONOMY);
        $dailyLimit = (int) Setting::get('line_daily_quota_limit', 8);
        $cooldownHours = (int) Setting::get('line_alert_cooldown_hours', 24);
        $sentToday = $this->getTodaySentCount();
        $usesFreeWebhook = !empty($this->webhookUrl);

        return [
            'mode' => $mode,
            'daily_limit' => $dailyLimit,
            'sent_today' => $sentToday,
            'remaining_today' => $dailyLimit > 0 ? max(0, $dailyLimit - $sentToday) : null,
            'cooldown_hours' => $cooldownHours,
            'uses_free_webhook' => $usesFreeWebhook,
        ];
    }

    /**
     * ตรวจสอบว่าประเภทการแจ้งเตือนนี้ควรส่งเข้า LINE หรือไม่ตามโหมดประหยัดโควต้า
     * (ยังบันทึกลง AppNotification ในเว็บแดชบอร์ดเสมอ)
     */
    public function shouldSendAlertType(string $type): bool
    {
        // สรุปรายวันส่งเสมอ (1 ข้อความ/วัน)
        if ($type === 'low_stock_digest') {
            return true;
        }

        // หากยังไม่มีค่า setting (เช่น unit test เดี่ยว) ให้ fallback เป็น realtime เพื่อคงพฤติกรรมเดิม
        $mode = (string) Setting::get('line_alert_mode', self::MODE_REALTIME);

        if ($mode === self::MODE_DIGEST_ONLY) {
            return $type === 'overdue_closing'
                && (bool) Setting::get('line_notify_overdue_closing', true);
        }

        if ($mode === self::MODE_ECONOMY) {
            return match ($type) {
                // สินค้าใกล้หมด: ไม่ยิง LINE ทีละชิ้น รวบส่งในสรุปรายวัน 09:00 แทน (ประหยัดโควต้าได้ >90%)
                'low_stock' => false,
                'out_of_stock' => (bool) Setting::get('line_realtime_out_of_stock', true),
                'abnormal_stock_drop' => (bool) Setting::get('line_realtime_abnormal_drop', true),
                'staff_late' => (bool) Setting::get('line_notify_staff_late', false),
                'shop_closed' => (bool) Setting::get('line_notify_shop_closed', false),
                'overdue_closing' => (bool) Setting::get('line_notify_overdue_closing', true),
                default => true,
            };
        }

        // MODE_REALTIME
        return match ($type) {
            'out_of_stock' => (bool) Setting::get('line_realtime_out_of_stock', true),
            'abnormal_stock_drop' => (bool) Setting::get('line_realtime_abnormal_drop', true),
            'staff_late' => (bool) Setting::get('line_notify_staff_late', true),
            'shop_closed' => (bool) Setting::get('line_notify_shop_closed', true),
            'overdue_closing' => (bool) Setting::get('line_notify_overdue_closing', true),
            default => true,
        };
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
                    $this->incrementTodaySentCount();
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
     * แปลงการแจ้งเตือนจากระบบเป็นข้อความสำหรับ LINE กลุ่มผู้บริหาร / กลุ่มสาขา
     * พร้อมระบบประหยัดโควต้า (โหมดประหยัด + Cooldown กันซ้ำ + จำกัดโควต้ารายวัน)
     */
    public function sendAdminAlert(string $type, string $title, string $body, array $data = []): bool
    {
        // 1. ตรวจสอบนโยบายประหยัดโควต้า LINE ตามประเภทการแจ้งเตือน
        if (!$this->shouldSendAlertType($type)) {
            Log::info('LINE alert skipped by alert mode policy (kept in dashboard)', [
                'type' => $type,
                'title' => $title,
            ]);
            return false;
        }

        // 2. ตรวจสอบ Cooldown กันส่งซ้ำสำหรับสินค้า/สาขาเดิม
        $cooldownKey = $this->resolveCooldownKey($type, $data);
        $cooldownHours = (int) Setting::get('line_alert_cooldown_hours', 0);

        if ($cooldownKey !== null && $cooldownHours > 0 && $this->safeCacheHas($cooldownKey)) {
            Log::info('LINE alert skipped by per-SKU cooldown', [
                'type' => $type,
                'key' => $cooldownKey,
            ]);
            return false;
        }

        // 3. ตรวจสอบโควต้าสูงสุดต่อวัน (ยกเว้นสรุปรายวัน low_stock_digest และกรณีใช้ Custom Webhook ฟรี)
        $dailyLimit = (int) Setting::get('line_daily_quota_limit', 0);
        $usesFreeWebhook = !empty($this->webhookUrl) && empty($data['force_line_api']);

        if ($type !== 'low_stock_digest' && !$usesFreeWebhook && $dailyLimit > 0 && $this->getTodaySentCount() >= $dailyLimit) {
            Log::info('LINE alert skipped by daily quota cap (kept in dashboard)', [
                'type' => $type,
                'sent_today' => $this->getTodaySentCount(),
                'daily_limit' => $dailyLimit,
            ]);
            return false;
        }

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
                : Branch::find($data['branch_id']);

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

        $sent = $this->sendMessage($text, $branchToken, $branchGroupId);

        if ($sent && $cooldownKey !== null && $cooldownHours > 0) {
            $this->safeCachePut($cooldownKey, true, now()->addHours($cooldownHours));
        }

        return $sent;
    }

    protected function safeCacheGet(string $key, mixed $default = null): mixed
    {
        try {
            return Cache::get($key, $default);
        } catch (\Throwable $e) {
            try {
                return Cache::store('file')->get($key, $default);
            } catch (\Throwable) {
                return $default;
            }
        }
    }

    protected function safeCacheHas(string $key): bool
    {
        try {
            return Cache::has($key);
        } catch (\Throwable $e) {
            try {
                return Cache::store('file')->has($key);
            } catch (\Throwable) {
                return false;
            }
        }
    }

    protected function safeCachePut(string $key, mixed $value, \DateTimeInterface|\DateInterval|int $ttl): void
    {
        try {
            Cache::put($key, $value, $ttl);
        } catch (\Throwable $e) {
            try {
                Cache::store('file')->put($key, $value, $ttl);
            } catch (\Throwable) {
                // ignore
            }
        }
    }

    protected function resolveCooldownKey(string $type, array $data): ?string
    {
        if (!in_array($type, ['low_stock', 'out_of_stock', 'abnormal_stock_drop'], true)) {
            return null;
        }

        $branchId = is_object($data['branch_id'] ?? null)
            ? $data['branch_id']->id
            : ($data['branch_id'] ?? null);
        $variantId = $data['variant_id'] ?? null;

        if (empty($branchId) || empty($variantId)) {
            return null;
        }

        return "line_alert_cd:{$type}:{$branchId}:{$variantId}";
    }

    protected function todayQuotaCacheKey(): string
    {
        return 'line_sent_count:' . now()->format('Y-m-d');
    }

    protected function incrementTodaySentCount(): void
    {
        $key = $this->todayQuotaCacheKey();
        $current = (int) $this->safeCacheGet($key, 0);
        $this->safeCachePut($key, $current + 1, now()->addHours(48));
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
        $dropped = $data['qty_dropped'] ?? (
            isset($data['qty_before'], $data['qty_after'])
                ? ((int) $data['qty_before'] - (int) $data['qty_after'])
                : '-'
        );
        $percent = isset($data['drop_percent']) ? round($data['drop_percent'], 1) . '%' : (
            isset($data['qty_before'], $data['qty_after']) && (int) $data['qty_before'] > 0
                ? round((((int) $data['qty_before'] - (int) $data['qty_after']) / (int) $data['qty_before']) * 100, 1) . '%'
                : '-'
        );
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
     * ฟอร์แมตข้อความ: สรุปสินค้าใกล้หมดประจำวัน (รวบจบใน 1 ข้อความ ประหยัดโควต้า LINE)
     */
    protected function formatLowStockDigestAlert(string $title, string $body, array $data, string $date, string $time): string
    {
        $totalCount = $data['total_count'] ?? '-';
        $outCount = $data['out_of_stock_count'] ?? null;
        $lowCount = $data['low_stock_count'] ?? null;

        $summaryLine = ($outCount !== null && $lowCount !== null)
            ? "📦 ต้องเติมทั้งหมด: {$totalCount} รายการ (หมด {$outCount} / ใกล้หมด {$lowCount})"
            : "📦 สินค้าใกล้หมด/หมด ทั้งหมด: {$totalCount} รายการ";

        $message = "📋 [สรุปสต็อกประจำวัน — มินลดา]\n"
            . "วันที่ {$date} ({$time})\n"
            . "--------------------------------\n"
            . "{$summaryLine}\n\n"
            . "{$body}";

        // ป้องกันข้อความเกินเพดาน 5,000 ตัวอักษรของ LINE (รวบจบใน 1 Push เสมอ)
        if (mb_strlen($message) > 4500) {
            $message = mb_substr($message, 0, 4450) . "\n...(ดูรายการทั้งหมดในระบบแอดมิน)";
        }

        return $message;
    }
}
