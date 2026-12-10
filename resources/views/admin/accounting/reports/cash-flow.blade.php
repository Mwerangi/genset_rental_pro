<x-admin-layout>
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Cash Flow Statement</h1>
            <p class="text-sm text-gray-500 mt-0.5">Indirect method, from posted journal entries</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.accounting.reports.profit-loss') }}" class="px-3 py-2 border border-gray-200 text-gray-600 rounded-lg text-sm hover:bg-gray-50">P&amp;L</a>
            <a href="{{ route('admin.accounting.reports.balance-sheet') }}" class="px-3 py-2 border border-gray-200 text-gray-600 rounded-lg text-sm hover:bg-gray-50">Balance Sheet</a>
            <a href="{{ route('admin.accounting.reports.cash-flow.export', ['from' => $from, 'to' => $to]) }}" class="px-3 py-2 bg-gray-800 text-white rounded-lg text-sm hover:bg-gray-900">Export CSV</a>
        </div>
    </div>

    @if($errors->any())<div class="mb-4 bg-red-50 border border-red-200 rounded-lg px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif

    <form method="GET" class="bg-white border border-gray-200 rounded-xl shadow-sm p-4 mb-5 flex flex-wrap gap-3 items-end">
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">From</label>
            <input type="date" name="from" value="{{ $from }}" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">To</label>
            <input type="date" name="to" value="{{ $to }}" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
        </div>
        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700">Run Report</button>
    </form>

    @php
        $fmt = fn ($n) => $n < 0 ? '(' . number_format(abs($n), 2) . ')' : number_format($n, 2);
        $cls = fn ($n) => $n < 0 ? 'text-red-700' : 'text-gray-900';
    @endphp

    <div class="grid grid-cols-4 gap-4 mb-6">
        <div class="bg-white border border-gray-200 rounded-xl p-4"><p class="text-xs text-gray-500">Operating</p><p class="text-lg font-bold {{ $cls($cf['operating']) }}">{{ $fmt($cf['operating']) }}</p></div>
        <div class="bg-white border border-gray-200 rounded-xl p-4"><p class="text-xs text-gray-500">Investing</p><p class="text-lg font-bold {{ $cls($cf['investing']) }}">{{ $fmt($cf['investing']) }}</p></div>
        <div class="bg-white border border-gray-200 rounded-xl p-4"><p class="text-xs text-gray-500">Financing</p><p class="text-lg font-bold {{ $cls($cf['financing']) }}">{{ $fmt($cf['financing']) }}</p></div>
        <div class="bg-blue-50 border border-blue-100 rounded-xl p-4"><p class="text-xs text-blue-600">Net change in cash</p><p class="text-lg font-bold {{ $cls($cf['net_change']) }}">{{ $fmt($cf['net_change']) }}</p></div>
    </div>

    <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden mb-6">
        <table class="w-full text-sm">
            <tbody>
                <tr class="bg-gray-50"><td colspan="2" class="px-4 py-2 font-bold text-gray-700 uppercase text-xs tracking-wide">Operating activities</td></tr>
                <tr><td class="px-4 py-2">Net {{ $cf['net_profit'] >= 0 ? 'profit' : 'loss' }} for the period</td><td class="px-4 py-2 text-right {{ $cls($cf['net_profit']) }}">{{ $fmt($cf['net_profit']) }}</td></tr>
                @foreach($cf['depreciation'] as $i)
                <tr><td class="px-4 py-1.5 pl-8 text-gray-600">Add back: {{ $i['name'] }}</td><td class="px-4 py-1.5 text-right {{ $cls($i['amount']) }}">{{ $fmt($i['amount']) }}</td></tr>
                @endforeach
                @if($cf['working_capital'])
                <tr><td colspan="2" class="px-4 pt-2 text-xs font-semibold text-gray-500">Changes in working capital</td></tr>
                @foreach($cf['working_capital'] as $i)
                <tr><td class="px-4 py-1.5 pl-8 text-gray-600"><span class="font-mono text-xs text-gray-400">{{ $i['code'] }}</span> {{ $i['name'] }}</td><td class="px-4 py-1.5 text-right {{ $cls($i['amount']) }}">{{ $fmt($i['amount']) }}</td></tr>
                @endforeach
                @endif
                <tr class="border-t border-gray-200 font-semibold"><td class="px-4 py-2">Net cash from operating activities</td><td class="px-4 py-2 text-right {{ $cls($cf['operating']) }}">{{ $fmt($cf['operating']) }}</td></tr>

                <tr class="bg-gray-50"><td colspan="2" class="px-4 py-2 font-bold text-gray-700 uppercase text-xs tracking-wide">Investing activities</td></tr>
                @forelse($cf['investing_items'] as $i)
                <tr><td class="px-4 py-1.5 pl-8 text-gray-600"><span class="font-mono text-xs text-gray-400">{{ $i['code'] }}</span> {{ $i['name'] }}</td><td class="px-4 py-1.5 text-right {{ $cls($i['amount']) }}">{{ $fmt($i['amount']) }}</td></tr>
                @empty
                <tr><td colspan="2" class="px-4 py-1.5 pl-8 text-gray-400">No investing activity</td></tr>
                @endforelse
                <tr class="border-t border-gray-200 font-semibold"><td class="px-4 py-2">Net cash from investing activities</td><td class="px-4 py-2 text-right {{ $cls($cf['investing']) }}">{{ $fmt($cf['investing']) }}</td></tr>

                <tr class="bg-gray-50"><td colspan="2" class="px-4 py-2 font-bold text-gray-700 uppercase text-xs tracking-wide">Financing activities</td></tr>
                @forelse($cf['financing_items'] as $i)
                <tr><td class="px-4 py-1.5 pl-8 text-gray-600"><span class="font-mono text-xs text-gray-400">{{ $i['code'] }}</span> {{ $i['name'] }}</td><td class="px-4 py-1.5 text-right {{ $cls($i['amount']) }}">{{ $fmt($i['amount']) }}</td></tr>
                @empty
                <tr><td colspan="2" class="px-4 py-1.5 pl-8 text-gray-400">No financing activity</td></tr>
                @endforelse
                <tr class="border-t border-gray-200 font-semibold"><td class="px-4 py-2">Net cash from financing activities</td><td class="px-4 py-2 text-right {{ $cls($cf['financing']) }}">{{ $fmt($cf['financing']) }}</td></tr>

                <tr class="border-t-2 border-gray-300 font-bold bg-blue-50/40"><td class="px-4 py-2.5">Net increase / (decrease) in cash</td><td class="px-4 py-2.5 text-right {{ $cls($cf['net_change']) }}">{{ $fmt($cf['net_change']) }}</td></tr>
                <tr><td class="px-4 py-2">Cash at beginning of period</td><td class="px-4 py-2 text-right">{{ $fmt($cf['opening_cash']) }}</td></tr>
                <tr class="border-t border-gray-300 font-bold"><td class="px-4 py-2.5">Cash at end of period</td><td class="px-4 py-2.5 text-right">{{ $fmt($cf['closing_cash']) }}</td></tr>
            </tbody>
        </table>
    </div>

    <div class="mb-6 rounded-lg px-4 py-3 text-sm border {{ $cf['reconciled'] ? 'bg-green-50 border-green-200 text-green-700' : 'bg-red-50 border-red-200 text-red-700' }}">
        {{ $cf['reconciled']
            ? 'Reconciled: opening cash + net change equals the closing cash balance in the ledger.'
            : 'Does not reconcile to the ledger cash balance — check for entries posted to accounts that are not classified.' }}
    </div>

    @if($cf['cash_accounts'])
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
        <div class="px-4 py-3 bg-gray-50 border-b border-gray-200 text-sm font-semibold text-gray-700">Cash &amp; bank accounts</div>
        <table class="w-full text-sm">
            <thead class="border-b border-gray-200"><tr>
                <th class="text-left px-4 py-2 font-semibold text-gray-600">Account</th>
                <th class="text-right px-4 py-2 font-semibold text-gray-600">Opening</th>
                <th class="text-right px-4 py-2 font-semibold text-gray-600">Closing</th>
                <th class="text-right px-4 py-2 font-semibold text-gray-600">Change</th>
            </tr></thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($cf['cash_accounts'] as $a)
                <tr>
                    <td class="px-4 py-2"><span class="font-mono text-gray-500">{{ $a['code'] }}</span> {{ $a['name'] }}</td>
                    <td class="px-4 py-2 text-right">{{ $fmt($a['opening']) }}</td>
                    <td class="px-4 py-2 text-right">{{ $fmt($a['closing']) }}</td>
                    <td class="px-4 py-2 text-right {{ $cls($a['closing'] - $a['opening']) }}">{{ $fmt($a['closing'] - $a['opening']) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</x-admin-layout>
