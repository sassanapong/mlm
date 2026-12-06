<?php

namespace App\Support;

use App\SalePage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * ประวัติการเข้าชมลิงก์แชร์ SalePage (ต่อสมาชิกเจ้าของลิงก์) พร้อมระบุช่องทางที่คนเข้ามา
 *  - ลำดับตัดสินช่องทาง: ?src= (ปุ่มแชร์/QR แนบมา) > เบราว์เซอร์ในแอป (UA) > Referer > direct
 *  - นับจำนวนคนด้วยคุกกี้สุ่ม (ไม่เก็บ IP), กดซ้ำจากคนเดิมในลิงก์/หน้าเดิมภายใน 30 นาทีนับครั้งเดียว
 *  - ไม่นับบอต/ตัวดึง preview ของแอปแชท และไม่นับตอนแอดมิน preview
 */
class LinkVisit
{
    const LABELS = [
        'line' => 'LINE', 'facebook' => 'Facebook', 'messenger' => 'Messenger', 'instagram' => 'Instagram',
        'tiktok' => 'TikTok', 'youtube' => 'YouTube', 'x' => 'X (Twitter)', 'google' => 'Google',
        'qr' => 'QR Code', 'other' => 'เว็บ/แอปอื่น', 'direct' => 'เปิดตรง (ไม่ทราบช่องทาง)',
    ];
    const DEDUPE_SECONDS = 1800;

    public static function label($channel): string
    {
        return self::LABELS[$channel] ?? 'เว็บ/แอปอื่น';
    }

    public static function isBot(Request $rs): bool
    {
        $ua = strtolower((string) $rs->userAgent());
        if ($ua === '') {
            return true;
        }
        return (bool) preg_match('~bot|crawl|spider|slurp|preview|facebookexternalhit|facebot|whatsapp|telegram|curl|wget|python|httpclient|headless|lighthouse|monitor|uptime~', $ua);
    }

    public static function channel(Request $rs): array
    {
        $src = strtolower(trim((string) $rs->query('src', '')));
        $src = preg_match('/^[a-z0-9_-]{1,40}$/', $src) ? $src : '';
        $ua = (string) $rs->userAgent();
        $host = strtolower((string) parse_url((string) $rs->headers->get('referer'), PHP_URL_HOST));
        $host = preg_replace('/^(www\.|m\.|l\.|lm\.|mobile\.)/', '', $host);
        if ($host !== '' && $host === strtolower(preg_replace('/^www\./', '', (string) $rs->getHost()))) {
            $host = ''; // มาจากเว็บเราเอง ไม่ใช่ช่องทางภายนอก
        }

        $channel = null;
        if ($src !== '' && isset(self::LABELS[$src]) && $src !== 'direct') {
            $channel = $src;
        } elseif (preg_match('~\bLine/|\bLIFF\b~i', $ua)) {
            $channel = 'line';
        } elseif (stripos($ua, 'Instagram') !== false) {
            $channel = 'instagram';
        } elseif (preg_match('~musical_ly|BytedanceWebview|TikTok~i', $ua)) {
            $channel = 'tiktok';
        } elseif (preg_match('~Messenger|FB_IAB/MESSENGER~i', $ua)) {
            $channel = 'messenger';
        } elseif (preg_match('~FBAN|FBAV|FB_IAB~', $ua)) {
            $channel = 'facebook';
        } elseif ($host !== '') {
            $map = [
                'line.me' => 'line', 'facebook.com' => 'facebook', 'fb.com' => 'facebook', 'messenger.com' => 'messenger',
                'instagram.com' => 'instagram', 'tiktok.com' => 'tiktok', 'youtube.com' => 'youtube', 'youtu.be' => 'youtube',
                't.co' => 'x', 'twitter.com' => 'x', 'x.com' => 'x', 'google.com' => 'google', 'google.co.th' => 'google',
            ];
            $channel = 'other';
            foreach ($map as $h => $c) {
                if ($host === $h || substr($host, -strlen('.' . $h)) === '.' . $h) {
                    $channel = $c;
                    break;
                }
            }
        } else {
            $channel = 'direct';
        }

        return ['channel' => $channel, 'src' => $src ?: null, 'host' => $host ?: null];
    }

    // บันทึกหนึ่งครั้งเข้าชม (คืนช่องทางที่ตรวจพบ หรือ null ถ้าไม่นับ)
    public static function record(Request $rs, SalePage $page, string $ref): ?string
    {
        if (self::isBot($rs)) {
            return null;
        }

        $vid = (string) $rs->cookie('sp_vid');
        if (!preg_match('/^[A-Za-z0-9]{20,40}$/', $vid)) {
            $vid = Str::random(32);
            Cookie::queue(Cookie::make('sp_vid', $vid, 60 * 24 * 365, '/', null, null, true, false, 'Lax'));
        }

        $d = self::channel($rs);

        if (!Cache::add('spv:' . sha1($vid . '|' . $page->id . '|' . $ref), 1, self::DEDUPE_SECONDS)) {
            return $d['channel']; // ครั้งซ้ำในช่วงเวลาเดียวกัน ไม่นับเพิ่ม
        }

        DB::table('salepage_link_visits')->insert([
            'salepage_id' => $page->id,
            'ref_user_name' => $ref,
            'visitor_id' => $vid,
            'channel' => $d['channel'],
            'src' => $d['src'],
            'referrer_host' => $d['host'] ? mb_substr($d['host'], 0, 100) : null,
            'device' => preg_match('~Mobile|Android|iPhone|iPad~i', (string) $rs->userAgent()) ? 'mobile' : 'desktop',
            'created_at' => now(),
        ]);

        return $d['channel'];
    }
}
