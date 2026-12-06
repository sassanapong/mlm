<?php

return [
    // บัญชีบริษัทสำหรับรับเงินโอน (ผู้ซื้อ SalePage ที่เลือก "โอนเงินและแนบสลิป") — ตั้งค่าใน .env
    'bank' => [
        'name' => env('SALEPAGE_BANK_NAME'),
        'number' => env('SALEPAGE_BANK_NUMBER'),
        'holder' => env('SALEPAGE_BANK_HOLDER'),
    ],
];
