<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\CashFlowService;
use Illuminate\Http\Request;

class CashFlowController extends Controller
{
    public function index(Request $request, CashFlowService $service)
    {
        [$from, $to] = $this->range($request);
        $cf = $service->build($from, $to);

        return view('admin.accounting.reports.cash-flow', compact('cf', 'from', 'to'));
    }

    public function export(Request $request, CashFlowService $service)
    {
        [$from, $to] = $this->range($request);
        $cf = $service->build($from, $to);

        return response()->streamDownload(function () use ($cf, $from, $to) {
            $h = fopen('php://output', 'w');
            fputs($h, "\xEF\xBB\xBF");
            $row = fn ($label, $amt = null) => fputcsv($h, [$label, $amt === null ? '' : number_format($amt, 2, '.', '')]);

            fputcsv($h, ["Cash Flow Statement {$from} to {$to}"]);
            fputcsv($h, []);
            $row('OPERATING ACTIVITIES');
            $row('Net profit / (loss)', $cf['net_profit']);
            foreach ($cf['depreciation'] as $i) $row('Add back: ' . $i['name'], $i['amount']);
            foreach ($cf['working_capital'] as $i) $row($i['name'], $i['amount']);
            $row('Net cash from operating activities', $cf['operating']);
            $row('INVESTING ACTIVITIES');
            foreach ($cf['investing_items'] as $i) $row($i['name'], $i['amount']);
            $row('Net cash from investing activities', $cf['investing']);
            $row('FINANCING ACTIVITIES');
            foreach ($cf['financing_items'] as $i) $row($i['name'], $i['amount']);
            $row('Net cash from financing activities', $cf['financing']);
            $row('Net increase / (decrease) in cash', $cf['net_change']);
            $row('Cash at beginning of period', $cf['opening_cash']);
            $row('Cash at end of period', $cf['closing_cash']);
            fclose($h);
        }, "cash-flow-{$from}-to-{$to}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function range(Request $request): array
    {
        $request->validate(['from' => 'nullable|date', 'to' => 'nullable|date|after_or_equal:from']);

        return [
            $request->get('from', now()->startOfYear()->toDateString()),
            $request->get('to', now()->toDateString()),
        ];
    }
}
