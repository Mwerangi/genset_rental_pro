@php $cs = $companySetting; @endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Financial Statements</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #2d2d2d; }
        .cover { margin-bottom: 18px; border-bottom: 2px solid #111827; padding-bottom: 10px; }
        .co { font-size: 16px; font-weight: bold; }
        .doc { font-size: 12px; color: #555; margin-top: 4px; }
        .fs-table, .fs-table td, .fs-table th { font-size: 10px !important; }
        .fs-block { page-break-after: always; }
        .fs-block:last-child { page-break-after: auto; }
        .ld-block { page-break-after: auto !important; margin-bottom: 14px; }
        .ld-table, .ld-table td, .ld-table th { font-size: 8.5px !important; }
        @include('admin.accounting.annual-report._styles')
    </style>
</head>
<body>
    <div class="cover">
        <div class="co">{{ $cs?->company_name ?? 'Milele Power' }}</div>
        <div class="doc">Financial Statements &mdash; {{ \Illuminate\Support\Carbon::parse($report['from'])->format('d M Y') }} to {{ \Illuminate\Support\Carbon::parse($report['to'])->format('d M Y') }}</div>
        <div class="doc">Generated {{ now()->format('d M Y H:i') }}</div>
    </div>
    @include('admin.accounting.annual-report._statements')
    @if(! empty($appendix))
        <div style="page-break-before: always;">
            <div class="co" style="font-size:14px;margin-bottom:4px;">Supporting Ledger Detail</div>
            <div class="doc" style="margin-bottom:12px;">Every journal line behind the account figures in the statements</div>
            @include('admin.accounting.annual-report._ledger-detail')
        </div>
    @endif
</body>
</html>
