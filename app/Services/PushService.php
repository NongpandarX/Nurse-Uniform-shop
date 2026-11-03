<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\User;

class PushService
{
    public function __construct(
        protected ?LineNotificationService $lineService = null
    ) {
        $this->lineService = $lineService ?? app(LineNotificationService::class);
    }

    /**
     * ส่ง Push Notification และบันทึกลง AppNotification สำหรับผู้ใช้
     */
    public function sendToUser(User $user, string $type, string $title, string $body, array $data = []): AppNotification
    {
        return AppNotification::create([
            'user_id' => $user->id,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'data' => $data,
            'created_at' => now(),
        ]);
    }

    /**
     * ส่งแจ้งเตือนถึง Admin ทุกคน (In-App Notification + LINE กลุ่มผู้บริหาร) (§5.7)
     */
    public function notifyAdmins(string $type, string $title, string $body, array $data = []): void
    {
        // 1. บันทึก In-App Notification ให้ Admin ทุกคน
        $admins = User::where('role', \App\Enums\Role::ADMIN)->get();

        foreach ($admins as $admin) {
            $this->sendToUser($admin, $type, $title, $body, $data);
        }

        // 2. ส่งเข้า LINE กลุ่มผู้บริหาร (ฟรี ไม่มีค่าใช้จ่าย)
        $this->lineService->sendAdminAlert($type, $title, $body, $data);
    }
}
