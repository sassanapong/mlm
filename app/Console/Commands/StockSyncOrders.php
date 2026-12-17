<?php

namespace App\Console\Commands;

use App\Services\StockService;
use Illuminate\Console\Command;

/**
 * ตามเก็บการตัด/คืนสต็อกของบิลที่สถานะเปลี่ยนจากช่องทางอื่น (เช่น แก้สถานะตรงใน DB / ยกเลิกบิล)
 * ตั้งเวลาไว้ใน app/Console/Kernel.php (ต้องมี cron: * * * * * php artisan schedule:run)
 */
class StockSyncOrders extends Command
{
    protected $signature = 'stock:sync-orders {--limit=500}';
    protected $description = 'ตัดสต็อกบิลที่ส่งของแล้วแต่ยังไม่ถูกตัด และคืนสต็อกบิลที่ยังไม่ส่งหรือถูกยกเลิก';

    public function handle()
    {
        $r = StockService::reconcile((int) $this->option('limit'));
        $this->info("ตัดสต็อก {$r['deducted']} บิล, คืนสต็อก {$r['returned']} บิล, สต็อกไม่พอตัด {$r['short']} บิล, ผิดพลาด {$r['errors']}");
        return $r['errors'] ? 1 : 0;
    }
}
