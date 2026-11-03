<?php

return [
    /*
    |--------------------------------------------------------------------------
    | LINE Notification Settings (§5.7)
    |--------------------------------------------------------------------------
    | ระบบแจ้งเตือนเข้า LINE กลุ่มผู้บริหาร (ฟรี ไม่มีค่าใช้จ่าย)
    | รองรับ 2 รูปแบบ:
    | 1. LINE Messaging API (Channel Access Token + Group ID)
    | 2. Custom Webhook URL (เช่น Google Apps Script Forwarder ไม่จำกัดโควต้า)
    */

    'enabled' => env('LINE_NOTIFY_ENABLED', true),

    // 1. LINE Messaging API (ส่งตรงเข้ากลุ่มผ่าน LINE Bot)
    'channel_access_token' => env('LINE_CHANNEL_ACCESS_TOKEN'),
    'group_id' => env('LINE_GROUP_ID'),

    // 2. Custom Webhook URL (ทางเลือกฟรี ไม่จำกัดโควต้า)
    'webhook_url' => env('LINE_WEBHOOK_URL'),

    // Timeout การเชื่อมต่อ (วินาที)
    'timeout' => (int) env('LINE_TIMEOUT', 10),
];

