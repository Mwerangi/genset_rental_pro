@foreach($appendix as $a)
    <div class="fs-block ld-block">
        <div class="fs-title" style="font-size:11px;">{{ $a['title'] }}</div>
        <div class="fs-sub">{{ $a['subtitle'] }}</div>
        <table class="fs-table ld-table">
            <thead>
                <tr><th style="text-align:left">Date</th><th style="text-align:left">Entry #</th><th style="text-align:left">Description</th><th style="text-align:right">Debit</th><th style="text-align:right">Credit</th><th style="text-align:right">Balance</th></tr>
            </thead>
            <tbody>
                @if($a['opening'] !== null)
                    <tr class="fs-subtotal"><td colspan="5">Balance brought forward</td><td style="text-align:right">{{ number_format($a['opening'], 2) }}</td></tr>
                @endif
                @foreach($a['rows'] as $r)
                    <tr>
                        <td>{{ $r['date'] }}</td><td>{{ $r['entry'] }}</td><td>{{ $r['description'] }}</td>
                        <td style="text-align:right">{{ $r['debit'] ? number_format($r['debit'], 2) : '' }}</td>
                        <td style="text-align:right">{{ $r['credit'] ? number_format($r['credit'], 2) : '' }}</td>
                        <td style="text-align:right">{{ number_format($r['balance'], 2) }}</td>
                    </tr>
                @endforeach
                <tr class="fs-subtotal"><td colspan="3">Total / closing balance</td><td style="text-align:right">{{ number_format($a['debit'], 2) }}</td><td style="text-align:right">{{ number_format($a['credit'], 2) }}</td><td style="text-align:right">{{ number_format($a['closing'], 2) }}</td></tr>
            </tbody>
        </table>
    </div>
@endforeach
