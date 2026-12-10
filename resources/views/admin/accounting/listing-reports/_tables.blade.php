@php
    $fmt = fn ($col, $v) => ! empty($col['num']) ? (($v === null || $v === '') ? '' : number_format((float) $v, ! empty($col['int']) ? 0 : 2)) : $v;
    $tables = array_merge([['title' => null, 'columns' => $data['columns'], 'rows' => $data['rows'], 'totals' => $data['totals']]], $data['summaries']);
@endphp
@foreach($tables as $t)
    <div class="lr-block">
        @if($t['title'])<div class="lr-title">{{ $t['title'] }}</div>@endif
        <table class="lr-table">
            <thead>
                <tr>@foreach($t['columns'] as $c)<th style="text-align: {{ ! empty($c['num']) ? 'right' : 'left' }};">{{ $c['label'] }}</th>@endforeach</tr>
            </thead>
            <tbody>
                @forelse($t['rows'] as $r)
                    <tr>@foreach($r as $i => $v)<td style="text-align: {{ ! empty($t['columns'][$i]['num']) ? 'right' : 'left' }};">{{ $fmt($t['columns'][$i], $v) }}</td>@endforeach</tr>
                @empty
                    <tr><td colspan="{{ count($t['columns']) }}" style="text-align:center;color:#9ca3af;padding:18px;">No records in this period.</td></tr>
                @endforelse
                @if($t['totals'] && count($t['rows']))
                    <tr class="lr-total">@foreach($t['totals'] as $i => $v)<td style="text-align: {{ ! empty($t['columns'][$i]['num']) ? 'right' : 'left' }};">{{ $fmt($t['columns'][$i], $v) }}</td>@endforeach</tr>
                @endif
            </tbody>
        </table>
    </div>
@endforeach
