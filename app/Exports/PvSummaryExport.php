<?php

namespace App\Exports;

use App\Support\PvSummary;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class PvSummaryExport implements WithMultipleSheets
{
    private $period;
    private $data;

    public function __construct(array $period, array $data)
    {
        $this->period = $period;
        $this->data = $data;
    }

    public function sheets(): array
    {
        $t = $this->data['totals'];

        $summary = [['รายงานสรุป PV', ''], ['ช่วงเวลา', $this->period['label']], ['จำนวนสมาชิก', $t['people']], ['', ''], ['ที่มา', 'PV']];
        foreach (PvSummary::SOURCES as $k => $label) {
            $summary[] = [$label, $t[$k]];
        }
        $summary[] = ['รวมทั้งหมด', $t['total']];
        $summary[] = ['', ''];
        $summary[] = ['ไม่นับในยอดรวม', ''];
        foreach (PvSummary::EXCLUDED as $type => $label) {
            $summary[] = [$label, (float) ($this->data['excluded'][$type] ?? 0)];
        }

        $people = [array_merge(['รหัสสมาชิก', 'ชื่อ-สกุล'], array_values(PvSummary::SOURCES), ['รวม'])];
        foreach ($this->data['rows'] as $r) {
            $line = [$r['username'], $r['name']];
            foreach (array_keys(PvSummary::SOURCES) as $k) {
                $line[] = $r[$k];
            }
            $line[] = $r['total'];
            $people[] = $line;
        }

        return [new PvSummarySheet('สรุปรวม', $summary), new PvSummarySheet('รายคน', $people)];
    }
}
