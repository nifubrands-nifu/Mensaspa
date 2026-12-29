<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index()
    {
        $list = collect(ReportService::LIST)->filter(fn ($v) => auth()->user()->hasPerm($v[1]));

        return view('admin.reports.index', ['list' => $list]);
    }

    public function show(Request $request, string $key, ReportService $svc)
    {
        abort_unless(isset(ReportService::LIST[$key]) && auth()->user()->hasPerm(ReportService::LIST[$key][1]), 404);
        $preset = $request->input('preset');
        [$from, $to] = match ($preset) {
            'today' => [today(), today()],
            'yesterday' => [today()->subDay(), today()->subDay()],
            'week' => [now()->startOfWeek(), now()],
            'last_month' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
            'year' => [now()->startOfYear(), now()],
            default => [
                $request->filled('from') ? Carbon::parse($request->input('from')) : now()->startOfMonth(),
                $request->filled('to') ? Carbon::parse($request->input('to')) : now(),
            ],
        };
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }
        $report = $svc->run($key, $from, $to);

        if ($request->input('format') === 'csv') {
            return response()->streamDownload(function () use ($report) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, array_values($report['columns']));
                foreach ($report['rows'] as $row) {
                    fputcsv($out, array_map(fn ($k) => $this->csvCell($row[$k] ?? '', $k, $report['money']), array_keys($report['columns'])));
                }
                if ($report['totals']) {
                    fputcsv($out, array_map(fn ($k) => $this->csvCell($report['totals'][$k] ?? '', $k, $report['money']), array_keys($report['columns'])));
                }
                fclose($out);
            }, $key.'_'.$from->format('Ymd').'_'.$to->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return view('admin.reports.show', ['key' => $key, 'report' => $report, 'from' => $from, 'to' => $to]);
    }

    private function csvCell(mixed $v, string $k, array $money): mixed
    {
        return in_array($k, $money, true) && is_numeric($v) ? number_format($v / 100, 2, '.', '') : $v;
    }
}
