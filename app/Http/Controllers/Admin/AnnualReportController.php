<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FiscalYear;
use App\Services\AnnualReportService;
use App\Services\LedgerDrilldownService;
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

    public function drill(Request $request, LedgerDrilldownService $drill)
    {
        $data = $request->validate([
            'scope' => ['required', 'string', 'max:40', 'regex:/^(account:[A-Za-z0-9._-]+|type:(revenue|expense)|profit)$/'],
            'from' => 'required|date', 'to' => 'required|date|after_or_equal:from',
            'mode' => 'required|in:period,balance',
        ]);

        $result = $drill->drill($data['scope'], $data['from'], $data['to'], $data['mode']);
        foreach ($result['rows'] as &$row) {
            $row['url'] = route('admin.accounting.journal-entries.show', $row['entry_id']);
        }

        return response()->json($result);
    }

    public function pdf(Request $request, AnnualReportService $service, LedgerDrilldownService $drill)
    {
        [$from, $to] = $this->range($request);
        $report = $service->build($from, $to);

        return Pdf::loadView('admin.accounting.annual-report.pdf', [
            'report' => $report,
            'appendix' => $request->get('detail', '1') === '0' ? [] : $drill->appendix($report),
            'companySetting' => \App\Models\CompanySetting::current(),
        ])->setPaper('a4', 'portrait')->download("financial-statements-{$from}-to-{$to}.pdf");
    }

    public function excel(Request $request, AnnualReportService $service, LedgerDrilldownService $drill)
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

        $appendix = $request->get('detail', '1') === '0' ? [] : $drill->appendix($report);
        if ($appendix) {
            $xlsx->addSheet('Ledger detail', $this->detailRows($appendix), [14, 18, 46, 18, 16, 16, 16]);
        }

        $tmp = tempnam(sys_get_temp_dir(), 'fs') . '.xlsx';
        $xlsx->save($tmp);

        return response()->download($tmp, "financial-statements-{$from}-to-{$to}.xlsx")->deleteFileAfterSend(true);
    }

    private function detailRows(array $appendix): array
    {
        $rows = [[['v' => 'Supporting ledger detail', 'bold' => true]], ['Every journal line behind the account figures in the statements'], []];
        foreach ($appendix as $a) {
            $rows[] = [['v' => $a['title'], 'bold' => true], $a['subtitle']];
            $rows[] = array_map(fn ($h) => ['v' => $h, 'bold' => true], ['Date', 'Entry #', 'Description', 'Source', 'Debit', 'Credit', 'Balance']);
            if ($a['opening'] !== null) {
                $rows[] = ['', '', 'Balance brought forward', '', null, null, (float) $a['opening']];
            }
            foreach ($a['rows'] as $r) {
                $rows[] = [$r['date'], $r['entry'], $r['description'], $r['source'], (float) $r['debit'], (float) $r['credit'], (float) $r['balance']];
            }
            $rows[] = [['v' => '', 'bold' => true], '', ['v' => 'Total / closing balance', 'bold' => true], '', ['v' => (float) $a['debit'], 'bold' => true], ['v' => (float) $a['credit'], 'bold' => true], ['v' => (float) $a['closing'], 'bold' => true]];
            $rows[] = [];
        }

        return $rows;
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
