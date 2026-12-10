<x-admin-layout>
    <div class="mb-6">
        <a href="{{ route('admin.accounting.fiscal-periods.index') }}" class="text-xs text-gray-500 hover:text-red-600">&larr; Fiscal Periods</a>
        <h1 class="text-2xl font-bold text-gray-900 mt-1">Year-End Close — {{ $fiscalYear->name }}</h1>
        <p class="text-gray-500 mt-1">All revenue and expense accounts are zeroed into Retained Earnings with one entry dated {{ $fiscalYear->end_date->format('d M Y') }}, and every period in the year is locked.</p>
    </div>

    @if(session('error'))<div class="mb-4 bg-red-50 border border-red-200 rounded-lg px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>@endif

    @if($blockers)
    <div class="mb-4 bg-amber-50 border border-amber-200 rounded-lg px-4 py-3 text-sm text-amber-800">
        <p class="font-semibold mb-1">Cannot close yet:</p>
        <ul class="list-disc ml-5">@foreach($blockers as $b)<li>{{ $b }}</li>@endforeach</ul>
    </div>
    @endif

    <div class="grid grid-cols-3 gap-4 mb-6">
        <div class="bg-white border border-gray-200 rounded-xl p-4"><p class="text-xs text-gray-500">Total revenue</p><p class="text-xl font-bold text-gray-900">TZS {{ number_format($preview['revenue'], 2) }}</p></div>
        <div class="bg-white border border-gray-200 rounded-xl p-4"><p class="text-xs text-gray-500">Total expenses</p><p class="text-xl font-bold text-gray-900">TZS {{ number_format($preview['expenses'], 2) }}</p></div>
        <div class="bg-white border border-gray-200 rounded-xl p-4">
            <p class="text-xs text-gray-500">Net {{ $preview['net_profit'] >= 0 ? 'profit' : 'loss' }} → Retained Earnings</p>
            <p class="text-xl font-bold {{ $preview['net_profit'] >= 0 ? 'text-green-700' : 'text-red-700' }}">TZS {{ number_format(abs($preview['net_profit']), 2) }}</p>
        </div>
    </div>

    <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden mb-6">
        <div class="px-4 py-3 bg-gray-50 border-b border-gray-200 text-sm font-semibold text-gray-700">Closing entry preview</div>
        <table class="w-full text-sm">
            <thead class="border-b border-gray-200">
                <tr>
                    <th class="text-left px-4 py-2 font-semibold text-gray-600">Account</th>
                    <th class="text-left px-4 py-2 font-semibold text-gray-600">Type</th>
                    <th class="text-right px-4 py-2 font-semibold text-gray-600">Year balance</th>
                    <th class="text-right px-4 py-2 font-semibold text-gray-600">Debit</th>
                    <th class="text-right px-4 py-2 font-semibold text-gray-600">Credit</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @php $dr = 0; $cr = 0; @endphp
                @forelse($preview['rows'] as $r)
                @php
                    $withDebit = $r->type === 'revenue' ? $r->net > 0 : $r->net < 0;
                    $amt = abs($r->net);
                    $withDebit ? $dr += $amt : $cr += $amt;
                @endphp
                <tr>
                    <td class="px-4 py-2"><span class="font-mono text-gray-600">{{ $r->code }}</span> {{ $r->name }}</td>
                    <td class="px-4 py-2 text-xs text-gray-500">{{ ucfirst($r->type) }}</td>
                    <td class="px-4 py-2 text-right text-gray-700">{{ number_format($r->net, 2) }}</td>
                    <td class="px-4 py-2 text-right">{{ $withDebit ? number_format($amt, 2) : '' }}</td>
                    <td class="px-4 py-2 text-right">{{ $withDebit ? '' : number_format($amt, 2) }}</td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">No revenue or expense activity in this year.</td></tr>
                @endforelse
                @if($preview['rows']->isNotEmpty())
                @php
                    $np = $preview['net_profit'];
                    $np < 0 ? $dr += abs($np) : $cr += $np;
                @endphp
                <tr class="bg-gray-50 font-medium">
                    <td class="px-4 py-2" colspan="3"><span class="font-mono text-gray-600">3200</span> Retained Earnings — net {{ $np >= 0 ? 'profit' : 'loss' }}</td>
                    <td class="px-4 py-2 text-right">{{ $np < 0 ? number_format(abs($np), 2) : '' }}</td>
                    <td class="px-4 py-2 text-right">{{ $np > 0 ? number_format($np, 2) : '' }}</td>
                </tr>
                <tr class="border-t-2 border-gray-300 font-bold">
                    <td class="px-4 py-2" colspan="3">Total</td>
                    <td class="px-4 py-2 text-right">{{ number_format($dr, 2) }}</td>
                    <td class="px-4 py-2 text-right">{{ number_format($cr, 2) }}</td>
                </tr>
                @endif
            </tbody>
        </table>
    </div>

    @if($fiscalYear->isClosed())
        <p class="text-sm text-gray-500">This year is closed @if($closingEntry)— closing entry <a class="text-red-600 hover:underline" href="{{ route('admin.accounting.journal-entries.show', $closingEntry) }}">{{ $closingEntry->entry_number }}</a>@endif.</p>
    @else
    <form method="POST" action="{{ route('admin.accounting.fiscal-periods.years.close', $fiscalYear) }}" onsubmit="return confirm('Close {{ $fiscalYear->name }}? This posts the closing entry and locks every period in the year.')">
        @csrf
        <button {{ $blockers ? 'disabled' : '' }} class="bg-red-600 text-white px-5 py-2 rounded-lg text-sm font-medium hover:bg-red-700 disabled:opacity-40 disabled:cursor-not-allowed">Post closing entry &amp; close year</button>
    </form>
    @endif
</x-admin-layout>
