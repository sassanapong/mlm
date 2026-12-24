<?php

namespace App\Http\Controllers\Backend;

use App\Exports\PvSummaryExport;
use App\Http\Controllers\Controller;
use App\Support\PvSummary;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class ReportPvSummaryController extends Controller
{
    public function index(Request $request)
    {
        [$period, $search, $sort] = $this->filters($request);
        $data = PvSummary::report($period, $search, $sort);

        $page = LengthAwarePaginator::resolveCurrentPage();
        $rows = new LengthAwarePaginator($data['rows']->forPage($page, 50)->values(), $data['rows']->count(), 50, $page, [
            'path' => $request->url(), 'query' => $request->query(),
        ]);

        $first = DB::table('jang_pv')->orderBy('id')->value('created_at');
        $years = range((int) now()->year, $first ? (int) substr($first, 0, 4) : (int) now()->year);

        return view('backend/ReportPvSummary/index', compact('period', 'search', 'sort', 'data', 'rows', 'years'));
    }

    public function excel(Request $request)
    {
        ini_set('memory_limit', '512M');
        [$period, $search, $sort] = $this->filters($request);
        $name = 'PV_summary_' . $period['start']->format('Ymd') . '-' . $period['end']->format('Ymd') . '.xlsx';

        return Excel::download(new PvSummaryExport($period, PvSummary::report($period, $search, $sort)), $name);
    }

    private function filters(Request $request): array
    {
        return [
            PvSummary::period($request->query()),
            trim((string) $request->query('q', '')),
            (string) $request->query('sort', 'total'),
        ];
    }
}
