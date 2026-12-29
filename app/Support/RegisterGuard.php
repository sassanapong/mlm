<?php

namespace App\Support;

use App\Customers;
use App\CustomersBank;
use Illuminate\Support\Facades\DB;

/**
 * เงื่อนไขกันข้อมูลซ้ำตอนสมัครสมาชิกใหม่ (ใช้ร่วมกันทุกช่องทางสมัคร)
 *  - บัตรประชาชน 1 ใบ สมัครได้ 1 รหัส
 *  - เบอร์โทร 1 เบอร์ สมัครได้ 1 รหัส
 *  - เลขบัญชีธนาคาร 1 บัญชี สมัครได้ 1 รหัส
 */
class RegisterGuard
{
    public const MSG_ID_CARD = 'เลขบัตรประชาชนนี้ลงทะเบียนครบ 1 รหัสแล้ว ไม่สามารถลงทะเบียนเพิ่มได้';
    public const MSG_PHONE = 'เบอร์โทรศัพท์นี้ถูกใช้สมัครสมาชิกแล้ว ไม่สามารถสมัครซ้ำได้';
    public const MSG_BANK = 'เลขบัญชีธนาคารนี้ถูกใช้สมัครสมาชิกแล้ว ไม่สามารถสมัครซ้ำได้';

    /**
     * กฎตรวจเลขบัตร: คนไทย = บัตรประชาชน 13 หลัก
     * ต่างชาติ = เลขพาสปอร์ต/บัตรประจำตัว 6–15 ตัว (พาสปอร์ตทั่วไปมีแค่ 7–9 ตัว ห้ามบังคับ 13)
     */
    public static function idCardRule($nationId): string
    {
        return $nationId == 1 ? 'required|digits:13' : 'required|min:6|max:15';
    }

    /** ข้อความผิดพลาดของ id_card ให้ตรงกับ idCardRule() */
    public static function idCardMessages($nationId): array
    {
        $length = $nationId == 1
            ? 'กรุณากรอกให้ครบ 13 หลัก'
            : 'เลขบัตร/พาสปอร์ตต้องมี 6-15 ตัวอักษร';

        return [
            'id_card.min' => $length,
            'id_card.max' => $length,
        ];
    }

    /**
     * ชื่อสัญชาติสำหรับคอลัมน์ customers.nation_id (เก็บเป็นชื่อ เช่น ไทย, พม่า)
     * ฟอร์มส่งมาเป็น id ของ dataset_business_location
     */
    public static function nationName($nationId): ?string
    {
        return DB::table('dataset_business_location')->where('id', $nationId)->value('name');
    }

    public static function phoneExists($phone): bool
    {
        $phone = trim((string) $phone);
        return $phone !== '' && Customers::where('phone', $phone)->exists();
    }

    public static function bankNoExists($bank_no): bool
    {
        $bank_no = preg_replace('/\D+/', '', (string) $bank_no);
        return $bank_no !== '' && CustomersBank::where('bank_no', $bank_no)->exists();
    }

    /** ข้อความผิดพลาดตัวแรกที่พบ หรือ null ถ้าไม่ซ้ำ ($checkIdCard=false ถ้าเช็คแยกไว้แล้ว) */
    public static function duplicateMessage($id_card, $phone, $bank_no, bool $checkIdCard = true): ?string
    {
        if ($checkIdCard && Customers::where('id_card', $id_card)->exists()) {
            return self::MSG_ID_CARD;
        }
        if (self::phoneExists($phone)) {
            return self::MSG_PHONE;
        }
        if (self::bankNoExists($bank_no)) {
            return self::MSG_BANK;
        }
        return null;
    }
}
