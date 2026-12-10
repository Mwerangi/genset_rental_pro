@php $fmt = fn ($n) => $n === null ? '' : ($n < 0 ? '(' . number_format(abs($n), 2) . ')' : number_format($n, 2)); @endphp
@foreach($report['statements'] as $st)
    <div class="fs-block">
        <div class="fs-title">{{ $st['title'] }}</div>
        <div class="fs-sub">{{ $st['subtitle'] }}</div>
        <table class="fs-table">
            <thead>
                <tr>
                    <th style="text-align:left"></th>
                    @foreach($st['columns'] as $c)<th style="text-align:right">{{ $c }}</th>@endforeach
                </tr>
            </thead>
            <tbody>
            @foreach($st['rows'] as $r)
                <tr class="fs-{{ $r['type'] }}">
                    <td>{{ $r['label'] }}</td>
                    @foreach($r['values'] as $v)<td style="text-align:right">{{ $fmt($v) }}</td>@endforeach
                </tr>
            @endforeach
            </tbody>
        </table>
        @if($st['check'])
            <div class="fs-check {{ $st['check']['ok'] ? 'ok' : 'bad' }}">{{ $st['check']['ok'] ? '✓' : '!' }} {{ $st['check']['message'] }}</div>
        @endif
    </div>
@endforeach
