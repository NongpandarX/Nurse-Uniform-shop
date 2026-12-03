<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * (§6.2 ค่าตั้งค่าระบบ settings + เกณฑ์สต็อกแยกหมวด/ไซส์ + โหมดประหยัดโควต้า LINE)
     */
    public function run(): void
    {
        $settings = [
            [
                'key' => 'max_accuracy_m',
                'value' => '40',
                'type' => 'int',
                'description' => 'ค่าความคลาดเคลื่อน GPS สูงสุดที่ยอมรับได้ (เมตร)',
            ],
            [
                'key' => 'geofence_required_for_count',
                'value' => 'true',
                'type' => 'boolean',
                'description' => 'ต้องอยู่ในรัศมีร้านเมื่อส่งนับสต็อกหรือไม่',
            ],
            [
                'key' => 'geofence_required_for_checklist',
                'value' => 'true',
                'type' => 'boolean',
                'description' => 'ต้องอยู่ในรัศมีร้านเมื่อส่งเช็คลิสต์หรือไม่',
            ],
            [
                'key' => 'geofence_required_for_closing',
                'value' => 'true',
                'type' => 'boolean',
                'description' => 'ต้องอยู่ในรัศมีร้านเมื่อแจ้งปิดร้านหรือไม่',
            ],
            [
                'key' => 'abnormal_drop_qty',
                'value' => '10',
                'type' => 'int',
                'description' => 'เกณฑ์จำนวนชิ้นที่ลดลงผิดปกติในครั้งเดียว (ชิ้น)',
            ],
            [
                'key' => 'abnormal_drop_percent',
                'value' => '50',
                'type' => 'int',
                'description' => 'เกณฑ์เปอร์เซ็นต์ที่ลดลงผิดปกติ (%) เมื่อยอดเดิมอย่างน้อย 10 ชิ้น',
            ],
            [
                'key' => 'abnormal_drop_min_before',
                'value' => '10',
                'type' => 'int',
                'description' => 'ยอดสต็อกเดิมขั้นต่ำก่อนคำนวณเปอร์เซ็นต์ลดลงผิดปกติ (กันเตือนเมื่อขายของเหลือน้อย)',
            ],
            [
                'key' => 'media_retention_days',
                'value' => '60',
                'type' => 'int',
                'description' => 'จำนวนวันที่เก็บรูปเช็คลิสต์ก่อนถูกลบอัตโนมัติ (วัน)',
            ],
            [
                'key' => 'default_min_qty',
                'value' => '3',
                'type' => 'int',
                'description' => 'ค่าสต็อกขั้นต่ำเริ่มต้นสำหรับชุด/กางเกง/กระโปรง (กรณีไม่ได้ระบุกลุ่มไซส์)',
            ],
            [
                'key' => 'default_min_qty_accessory',
                'value' => '5',
                'type' => 'int',
                'description' => 'ค่าสต็อกขั้นต่ำเริ่มต้นสำหรับอุปกรณ์เสริม/หมวก',
            ],

            // เกณฑ์สต็อกขั้นต่ำแยกหมวดสินค้าและกลุ่มไซส์ (เหมาะสมกับร้านชุดพยาบาล)
            [
                'key' => 'min_qty_top_core',
                'value' => '3',
                'type' => 'int',
                'description' => 'ขั้นต่ำ เสื้อพยาบาล ไซส์หลักขายดี (S, M, L)',
            ],
            [
                'key' => 'min_qty_top_mid',
                'value' => '2',
                'type' => 'int',
                'description' => 'ขั้นต่ำ เสื้อพยาบาล ไซส์รอง (SS, XL, XXL)',
            ],
            [
                'key' => 'min_qty_top_rare',
                'value' => '1',
                'type' => 'int',
                'description' => 'ขั้นต่ำ เสื้อพยาบาล ไซส์พิเศษ (SSS, 3XL, 4XL, 5XL)',
            ],
            [
                'key' => 'min_qty_pants_core',
                'value' => '5',
                'type' => 'int',
                'description' => 'ขั้นต่ำ กางเกง ไซส์หลักขายดี (S, M, L, XL)',
            ],
            [
                'key' => 'min_qty_pants_mid',
                'value' => '3',
                'type' => 'int',
                'description' => 'ขั้นต่ำ กางเกง ไซส์รอง (SSS, SS, XXL)',
            ],
            [
                'key' => 'min_qty_pants_rare',
                'value' => '2',
                'type' => 'int',
                'description' => 'ขั้นต่ำ กางเกง ไซส์พิเศษ (3XL, 4XL, 5XL)',
            ],
            [
                'key' => 'min_qty_skirt_core',
                'value' => '3',
                'type' => 'int',
                'description' => 'ขั้นต่ำ กระโปรง ไซส์หลักขายดี (S, M, L)',
            ],
            [
                'key' => 'min_qty_skirt_mid',
                'value' => '2',
                'type' => 'int',
                'description' => 'ขั้นต่ำ กระโปรง ไซส์รอง (SS, XL, XXL)',
            ],
            [
                'key' => 'min_qty_skirt_rare',
                'value' => '1',
                'type' => 'int',
                'description' => 'ขั้นต่ำ กระโปรง ไซส์พิเศษ (SSS, 3XL, 4XL, 5XL)',
            ],
            [
                'key' => 'min_qty_hat',
                'value' => '5',
                'type' => 'int',
                'description' => 'ขั้นต่ำ หมวกพยาบาล / หมวกผู้ช่วย',
            ],
            [
                'key' => 'min_qty_accessory',
                'value' => '5',
                'type' => 'int',
                'description' => 'ขั้นต่ำ อุปกรณ์เสริม (เข็มขัด, กระดุม, เข็ม)',
            ],

            // โหมดประหยัดโควต้า LINE Messaging API (แผนฟรี 300 ข้อความ/เดือน)
            [
                'key' => 'line_alert_mode',
                'value' => 'economy',
                'type' => 'string',
                'description' => 'โหมดการส่ง LINE: economy (ประหยัด-แนะนำ), digest_only (สรุปวันละครั้ง), realtime (ส่งทันทีทุกชิ้น)',
            ],
            [
                'key' => 'line_daily_quota_limit',
                'value' => '8',
                'type' => 'int',
                'description' => 'จำกัดจำนวนการส่ง LINE ด่วนสูงสุดต่อวัน (ไม่นับสรุปประจำวัน 09:00) กันเกินโควต้าฟรี 300 ข้อความ/เดือน',
            ],
            [
                'key' => 'line_alert_cooldown_hours',
                'value' => '24',
                'type' => 'int',
                'description' => 'ระยะเวลาพักไม่ส่ง LINE ซ้ำสำหรับสินค้า/สาขาเดิม (ชั่วโมง)',
            ],
            [
                'key' => 'line_realtime_out_of_stock',
                'value' => 'true',
                'type' => 'boolean',
                'description' => 'ในโหมดประหยัด: ส่ง LINE ด่วนเมื่อสินค้าหมดสต็อก (0 ชิ้น) หรือไม่',
            ],
            [
                'key' => 'line_realtime_abnormal_drop',
                'value' => 'true',
                'type' => 'boolean',
                'description' => 'ในโหมดประหยัด: ส่ง LINE ด่วนเมื่อสต็อกลดลงผิดปกติหรือไม่',
            ],
            [
                'key' => 'line_notify_staff_late',
                'value' => 'false',
                'type' => 'boolean',
                'description' => 'ส่ง LINE เมื่อพนักงานเข้างานสาย (ปิดไว้เพื่อประหยัดโควต้า ดูในแดชบอร์ดได้ฟรี)',
            ],
            [
                'key' => 'line_notify_shop_closed',
                'value' => 'false',
                'type' => 'boolean',
                'description' => 'ส่ง LINE เมื่อสาขาแจ้งปิดร้านปกติ (ปิดไว้เพื่อประหยัดโควต้า ส่งเฉพาะกรณีปิดช้า)',
            ],
            [
                'key' => 'line_notify_overdue_closing',
                'value' => 'true',
                'type' => 'boolean',
                'description' => 'ส่ง LINE ด่วนเมื่อสาขาเลยเวลาปิดร้านแล้วยังไม่แจ้งปิด',
            ],
            [
                'key' => 'low_stock_ignore_unstocked',
                'value' => 'true',
                'type' => 'boolean',
                'description' => 'ในสรุปประจำวัน: ข้ามรายการที่ยังไม่เคยมีสต็อกเข้าเลย (qty = 0 ตั้งแต่แรก) เพื่อไม่ให้ข้อความรก',
            ],

            // PromptPay POS
            [
                'key' => 'promptpay_id',
                'value' => '0658401328',
                'type' => 'string',
                'description' => 'เบอร์โทรศัพท์หรือเลขพร้อมเพย์สำหรับรับชำระเงินหน้าร้าน POS',
            ],
            [
                'key' => 'promptpay_name',
                'value' => 'ร้านชุดพยาบาล มินลดา',
                'type' => 'string',
                'description' => 'ชื่อบัญชีพร้อมเพย์ที่แสดงบนหน้าจอ QR ชำระเงิน',
            ],
        ];

        foreach ($settings as $item) {
            Setting::updateOrCreate(
                ['key' => $item['key']],
                $item
            );
        }
    }
}
