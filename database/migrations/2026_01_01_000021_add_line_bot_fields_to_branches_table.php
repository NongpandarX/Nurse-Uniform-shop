<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * เพิ่มคอลัมน์รองรับ LINE Bot ประจำสาขา เพื่อกระจายโควต้าข้อความฟรี (300 ข้อความ/เดือน/บอท)
     */
    public function up(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->text('line_channel_access_token')->nullable()->after('is_active')
                ->comment('Channel Access Token ของ LINE Bot ประจำสาขา (ถ้าไม่ระบุจะใช้ค่าส่วนกลางจาก .env)');
            $table->string('line_group_id')->nullable()->after('line_channel_access_token')
                ->comment('Group ID ของ LINE ประจำสาขา (ถ้าไม่ระบุจะใช้กลุ่มส่วนกลางจาก .env)');
            $table->boolean('line_notify_enabled')->default(true)->after('line_group_id')
                ->comment('เปิด/ปิด แจ้งเตือน LINE ของสาขานี้');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->dropColumn([
                'line_channel_access_token',
                'line_group_id',
                'line_notify_enabled',
            ]);
        });
    }
};

