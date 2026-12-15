<?php

namespace App\Support;

use App\SalePage;
use Illuminate\Support\Facades\DB;

/**
 * ตัวช่วยอ่านข้อมูล SalePage: สินค้า/ราคาปลีก, ประกอบข้อมูลหน้า, ทำความสะอาดข้อความ
 */
class SalePageService
{
    // สินค้าที่นำมาทำเซต SalePage ได้: เปิดขาย + มีราคาปลีก (products_cost.selling_price ของ business_location 1)
    // ตัดสินค้าที่มีกติกาเฉพาะสมาชิกออก เพราะผู้ซื้อจาก SalePage ไม่ใช่สมาชิกและไม่ผ่านการตรวจสิทธิ์เหล่านี้:
    //  - โปรอัพ STAR (products.promo_type)  - โปรสินค้า $ (ชื่อขึ้นต้น $)  - หมวดที่ตั้งสิทธิ์/จำกัดจำนวน (dataset_categories)
    // หมวดสินค้าจาก Dataset (dataset_categories) ที่เปิดใช้งาน ภาษาไทย
    public static function categories(): array
    {
        return DB::table('dataset_categories')->where('lang_id', 1)->where('status', 1)->whereNull('deleted_at')
            ->orderBy('category_id')->get(['category_id as id', 'category_name as name'])
            ->map(function ($r) { return ['id' => (int) $r->id, 'name' => $r->name]; })->all();
    }

    public static function products()
    {
        $restricted = \App\Services\CategoryAccessService::restrictedCategories()->keys()->all();

        return DB::table('products')
            ->join('products_details', 'products_details.product_id_fk', '=', 'products.id')
            ->join('products_cost', 'products_cost.product_id_fk', '=', 'products.id')
            ->where('products.status', 1)
            ->whereNull('products.promo_type')
            ->when($restricted, function ($q) use ($restricted) { $q->whereNotIn('products.category_id', $restricted); })
            ->where('products_details.lang_id', 1)
            ->where('products_details.product_name', 'not like', '$%')
            ->where('products_cost.business_location_id', 1)
            ->whereNull('products_cost.deleted_at')
            ->orderBy('products_details.product_name')
            ->get([
                'products.id as id',
                'products_details.product_name as name',
                'products_cost.selling_price as retail',
                'products_cost.pv as pv',
            ])
            ->map(function ($p) {
                return ['id' => (int) $p->id, 'name' => $p->name, 'retail' => (float) $p->retail, 'pv' => (int) $p->pv];
            })
            ->values()
            ->all();
    }

    // ราคาปลีกต่อชิ้นของสินค้า (id => ราคา)
    public static function retailMap(array $productIds): array
    {
        if (!$productIds) {
            return [];
        }
        return DB::table('products_cost')
            ->whereIn('product_id_fk', $productIds)
            ->where('business_location_id', 1)
            ->whereNull('deleted_at')
            ->pluck('selling_price', 'product_id_fk')
            ->map(function ($v) { return (float) $v; })
            ->all();
    }

    public static function cleanHtml($html): string
    {
        return trim(strip_tags((string) $html, '<p><br><b><strong><i><em><ul><ol><li>'));
    }

    public static function cleanUrl($url): string
    {
        $url = trim((string) $url);
        // ไฟล์วิดีโอที่อัปโหลดผ่านระบบเรา (/salepage/videos/xxx.mp4)
        if (preg_match('~^/salepage/videos/[A-Za-z0-9._-]+\.(mp4|webm)$~i', $url)) {
            return $url;
        }
        return preg_match('~^https?://[^\s<>"\']+$~i', $url) ? mb_substr($url, 0, 500) : '';
    }

    // รูปที่อัปโหลดผ่านระบบเราเท่านั้น
    public static function cleanImage($path): ?string
    {
        $path = (string) $path;
        return preg_match('~^/salepage/[A-Za-z0-9._-]+\.(jpe?g|png|webp)$~i', $path) ? $path : null;
    }

    // ไฟล์วิดีโอที่อัปโหลดเองในระบบ (/salepage/videos/xxx.mp4|webm)
    public static function isUploadedVideo($path): bool
    {
        return (bool) preg_match('~^/salepage/videos/[A-Za-z0-9._-]+\.(mp4|webm)$~i', (string) $path);
    }

    // ลบไฟล์วิดีโอจริง เมื่อไม่มีบล็อกหน้าใดและไม่มีส่วนแรกของหน้า Affiliate อ้างถึงแล้วเท่านั้น
    public static function purgeVideoFile($path): bool
    {
        if (!self::isUploadedVideo($path)) {
            return false;
        }
        foreach (\Illuminate\Support\Facades\DB::table('salepage_blocks')->where('type', 'video')->pluck('data') as $json) {
            if (((json_decode((string) $json, true) ?: [])['url'] ?? null) === $path) {
                return false;
            }
        }
        if (SalePageIntro::get()['video'] === $path) {
            return false;
        }
        $file = public_path(ltrim($path, '/'));

        return is_file($file) ? @unlink($file) : false;
    }

    // ลิงก์วิดีโอ -> ['type' => 'iframe'|'file'|'link', 'src' => ...]
    public static function video($url): ?array
    {
        $url = self::cleanUrl($url);
        if ($url === '') {
            return null;
        }
        if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m)) {
            return ['type' => 'iframe', 'src' => 'https://www.youtube.com/embed/' . $m[1]];
        }
        if (preg_match('~\.(mp4|webm)(\?.*)?$~i', $url)) {
            return ['type' => 'file', 'src' => $url];
        }
        return ['type' => 'link', 'src' => $url];
    }

    // ข้อมูลหน้าสำหรับผู้ซื้อ (บล็อก + เซตที่เปิด พร้อมราคาปลีกรวม)
    public static function publicData(SalePage $page): array
    {
        $page->load(['blocks', 'offers' => function ($q) { $q->where('is_active', 1); }, 'offers.items']);

        $pids = $page->offers->flatMap(function ($o) { return $o->items->pluck('product_id'); })->unique()->values()->all();
        $retail = self::retailMap($pids);

        $offers = [];
        foreach ($page->offers as $o) {
            $qty = (int) $o->items->sum('qty');
            $sum = 0;
            foreach ($o->items as $it) {
                $sum += ($retail[$it->product_id] ?? 0) * $it->qty;
            }
            $offers[] = [
                'id' => $o->id, 'name' => $o->name, 'badge' => (string) $o->badge, 'image' => $o->image,
                'qty' => $qty, 'price' => (float) $o->price, 'retail' => (float) $sum,
                'ship' => $o->ship_mode, 'ship_fee' => (float) $o->ship_fee,
            ];
        }

        $blocks = [];
        foreach ($page->blocks as $b) {
            $d = $b->data_array;
            $blocks[] = ['type' => $b->type] + $d;
        }

        return [
            'id' => $page->id, 'slug' => $page->slug, 'name' => $page->name,
            'cta' => $page->cta_text, 'og_title' => $page->og_title, 'og_image' => $page->og_image,
            'blocks' => $blocks, 'offers' => $offers,
        ];
    }
}
