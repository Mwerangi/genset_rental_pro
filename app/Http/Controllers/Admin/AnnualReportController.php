<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FiscalYear;
use App\Services\AnnualReportService;
use App\Support\XlsxWriter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class AnnualReportController extends Controller
{
    public function index(Request $request, AnnualReportService $service)
    {
        [$from, $to] = $this->range($request);
        $report = $service->build($from, $to);
        $fiscalYears = FiscalYear::orderByDesc('start_date')->get();

        return view('admin.accounting.annual-report.index', compact('report', 'from', 'to', 'fiscalYears'));
    }

    public function pdf(Request $request, AnnualReportService $service)
    {
        [$from, $to] = $this->range($request);
        $report = $service->build($from, $to);

        return Pdf::loadView('admin.accounting.annual-report.pdf', [
            'report' => $report,
            'companySetting' => \App\Models\CompanySetting::current(),
        ])->setPaper('a4', 'portrait')->download("financial-statements-{$from}-to-{$to}.pdf");
    }

    public function excel(Request $request, AnnualReportService $service)
    {
        [$from, $to] = $this->range($request);
        $report = $service->build($from, $to);

        $xlsx = new XlsxWriter();
        foreach ($report['statements'] as $st) {
            $rows = [
                [['v' => $st['title'], 'bold' => true]],
                [$st['subtitle']],
                [],
                array_merge([['v' => '', 'bold' => true]], array_map(fn ($c) => ['v' => $c, 'bold' => true], $st['columns'])),
            ];
            foreach ($st['rows'] as $r) {
                $bold = in_array($r['type'], ['section', 'subtotal', 'total'], true);
                $cells = [['v' => $r['label'], 'bold' => $bold]];
                foreach ($r['values'] as $v) {
                    $cells[] = ['v' => $v === null ? null : (float) $v, 'bold' => $bold];
                }
                $rows[] = $cells;
            }
            if ($st['check']) {
                $rows[] = [];
                $rows[] = [$st['check']['message']];
            }
            $xlsx->addSheet($st['title'], $rows, array_merge([46], array_fill(0, count($st['columns']), 20)));
        }

        $tmp = tempnam(sys_get_temp_dir(), 'fs') . '.xlsx';
        $xlsx->save($tmp);

        return response()->download($tmp, "financial-statements-{$from}-to-{$to}.xlsx")->deleteFileAfterSend(true);
    }

    private function range(Request $request): array
    {
        $request->validate(['from' => 'nullable|date', 'to' => 'nullable|date|after_or_equal:from']);

        return [
            $request->get('from', now()->startOfYear()->toDateString()),
            $request->get('to', now()->endOfYear()->toDateString()),
        ];
    }
}
