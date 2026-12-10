<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $data['title'] }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #2d2d2d; }
        .cover { margin-bottom: 14px; border-bottom: 2px solid #111827; padding-bottom: 8px; }
        .co { font-size: 16px; font-weight: bold; }
        .doc { font-size: 11px; color: #555; margin-top: 3px; }
        .lr-table, .lr-table td, .lr-table th { font-size: 8.5px !important; }
        .lr-block + .lr-block { page-break-before: always; }
        @include('admin.accounting.listing-reports._styles')
    </style>
</head>
<body>
    <div class="cover">
        <div class="co">{{ $companySetting?->company_name ?? 'Milele Power' }}</div>
        <div class="doc"><strong>{{ $data['title'] }}</strong> &mdash; {{ $data['subtitle'] }}</div>
        <div class="doc">Generated {{ now()->format('d M Y H:i') }}</div>
    </div>
    @include('admin.accounting.listing-reports._tables')
</body>
</html>
