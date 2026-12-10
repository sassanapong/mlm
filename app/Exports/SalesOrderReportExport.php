<?php

namespace App\Exports;

use App\Services\SalesOrderService;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;

class SalesOrderReportExport implements WithMultipleSheets
{
    protected $filters;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function sheets(): array
    {
        $r = SalesOrderService::report($this->filters);
        return [
            new SalesOrderReportSheet('ตามลูกค้า',
                ['ลูกค้า', 'จำนวนใบ', 'ยอดขาย', 'มูลค่าส่งแล้ว', 'มูลค่าค้างส่ง'],
                array_map('array_values', $r['by_customer'])),
            new SalesOrderReportSheet('ตามสินค้า',
                ['รหัส SKU', 'สินค้า', 'หน่วย', 'จำนวนสั่ง', 'ส่งแล้ว', 'ค้างส่ง', 'ยอดขาย'],
                array_map('array_values', $r['by_sku'])),
            new SalesOrderReportSheet('ใบค้างส่ง',
                ['เลขที่ SO', 'วันที่สั่ง', 'กำหนดส่ง', 'ลูกค้า', 'ยอดรวม', 'มูลค่าค้างส่ง'],
                array_map('array_values', $r['outstanding'])),
        ];
    }
}

class SalesOrderReportSheet implements FromArray, WithHeadings, WithTitle
{
    protected $title;
    protected $headings;
    protected $rows;

    public function __construct(string $title, array $headings, array $rows)
    {
        $this->title = $title;
        $this->headings = $headings;
        $this->rows = $rows;
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return $this->headings;
    }

    public function title(): string
    {
        return $this->title;
    }
}
