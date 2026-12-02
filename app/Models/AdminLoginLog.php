<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminLoginLog extends Model
{
    protected $table = 'admin_login_logs';
    protected $guarded = [];
    public $timestamps = false;
    protected $casts = ['success' => 'boolean', 'created_at' => 'datetime'];

    public static function record(?\App\Member $member, ?string $username, bool $success, $request): void
    {
        try {
            static::create([
                'member_id' => $member ? $member->id : null,
                'username' => mb_substr((string) $username, 0, 191),
                'success' => $success,
                'ip' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // ห้ามให้การบันทึก log ทำให้ login ล้ม (เช่น ยังไม่ได้ migrate)
            report($e);
        }
    }
}
