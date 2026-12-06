<?php

return [
    // บัญชีบริษัทสำหรับรับเงินโอน (ผู้ซื้อ SalePage ที่เลือก "โอนเงินและแนบสลิป") — ตั้งค่าใน .env
    'bank' => [
        'name' => env('SALEPAGE_BANK_NAME', 'ธนาคารกสิกรไทย (สาขา เซนทรัล เฟสติวัล หาดใหญ่)'),
        'number' => env('SALEPAGE_BANK_NUMBER', '035-1-66563-7'),
        'holder' => env('SALEPAGE_BANK_HOLDER', 'บริษัท มารวยด้วยกัน จำกัด'),
    ],
    // ตรวจสลิปด้วย SlipOK (ค่าเดียวกับการเติม e-Wallet) — ตรวจไม่ผ่านจะรอแอดมินอนุมัติเอง
    'slipok' => [
        'enabled' => env('SALEPAGE_SLIPOK_ENABLED', true),
        'branch_id' => env('SALEPAGE_SLIPOK_BRANCH', '33195'),
        'api_key' => env('SALEPAGE_SLIPOK_KEY', 'SLIPOKCCY5JZ4'),
    ],
];
