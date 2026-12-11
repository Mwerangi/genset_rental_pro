<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\CompanySetting;
use App\Models\Account;
use App\Models\FiscalYear;
use App\Services\ListingReportService;
use App\Support\XlsxWriter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class ListingReportController extends Controller
{
    public function show(Request $request, string $report, ListingReportService $service)
    {
        [$from, $to, $filters] = $this->params($request, $report);
        $data = $service->build($report, $from, $to, $filters);

        return view('admin.accounting.listing-reports.index', [
            'data' => $data, 'report' => $report, 'from' => $from, 'to' => $to, 'filters' => $filters,
            'fiscalYears' => FiscalYear::orderByDesc('start_date')->get(),
            'ledgerAccounts' => $report === 'expenses' ? Account::where('type', 'expense')->orderBy('code')->get(['id', 'code', 'name']) : collect(),
            'bankAccounts' => $report === 'bank-statement' ? BankAccount::orderBy('name')->get(['id', 'name', 'currency']) : collect(),
            'titles' => ListingReportService::REPORTS,
        ]);
    }

    public function pdf(Request $request, string $report, ListingReportService $service)
    {
        [$from, $to, $filters] = $this->params($request, $report);
        $data = $service->build($report, $from, $to, $filters);

        return Pdf::loadView('admin.accounting.listing-reports.pdf', ['data' => $data, 'companySetting' => CompanySetting::current()])
            ->setPaper('a4', 'landscape')->download("{$report}-{$from}-to-{$to}.pdf");
    }

    public function excel(Request $request, string $report, ListingReportService $service)
    {
        [$from, $to, $filters] = $this->params($request, $report);
        $data = $service->build($report, $from, $to, $filters);

        $xlsx = new XlsxWriter();
        $xlsx->addSheet($data['title'], $this->sheetRows($data['title'], $data['subtitle'], $data['columns'], $data['rows'], $data['totals']),
            array_map(fn ($c) => ! empty($c['num']) ? 16 : (in_array($c['label'], ['Description', 'Allocated To', 'Client']) ? 42 : 18), $data['columns']));
        foreach ($data['summaries'] as $s) {
            $xlsx->addSheet($s['title'], $this->sheetRows($data['title'] . ' — ' . $s['title'], $data['subtitle'], $s['columns'], $s['rows'], $s['totals']),
                array_map(fn ($c) => ! empty($c['num']) ? 16 : 34, $s['columns']));
        }

        $tmp = tempnam(sys_get_temp_dir(), 'lr') . '.xlsx';
        $xlsx->save($tmp);

        return response()->download($tmp, "{$report}-{$from}-to-{$to}.xlsx")->deleteFileAfterSend(true);
    }

    private function sheetRows(string $title, string $subtitle, array $columns, array $rows, ?array $totals): array
    {
        $out = [[['v' => $title, 'bold' => true]], [$subtitle], [], array_map(fn ($c) => ['v' => $c['label'], 'bold' => true], $columns)];
        foreach ($rows as $r) {
            $out[] = array_map(fn ($v, $i) => ! empty($columns[$i]['num']) ? (float) $v : (string) $v, $r, array_keys($r));
        }
        if ($totals) {
            $out[] = array_map(fn ($v, $i) => ['v' => ! empty($columns[$i]['num']) ? (float) $v : (string) $v, 'bold' => true], $totals, array_keys($totals));
        }

        return $out;
    }

    private function params(Request $request, string $report): array
    {
        abort_unless(isset(ListingReportService::REPORTS[$report]), 404);
        $request->validate([
            'from' => 'nullable|date', 'to' => 'nullable|date|after_or_equal:from',
            'account_id' => 'nullable|integer', 'status' => 'nullable|in:approved_posted,all', 'bank_account_id' => 'nullable|integer',
        ]);

        return [
            $request->get('from', now()->startOfYear()->toDateString()),
            $request->get('to', now()->endOfYear()->toDateString()),
            $request->only(['account_id', 'status', 'bank_account_id']),
        ];
    }
}
