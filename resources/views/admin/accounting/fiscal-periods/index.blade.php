<x-admin-layout>
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Fiscal Years &amp; Periods</h1>
            <p class="text-gray-500 mt-1">Close a period to lock it — nothing can be posted, created or deleted in a closed period.</p>
        </div>
        @if($currentPeriod)
        <div class="text-right text-sm">
            <span class="text-gray-500">Current period:</span>
            <span class="font-semibold text-gray-900">{{ $currentPeriod->name }}</span>
            <span class="ml-1 inline-flex px-2 py-0.5 rounded text-xs font-semibold {{ $currentPeriod->isClosed() ? 'bg-red-50 text-red-700' : 'bg-green-50 text-green-700' }}">{{ ucfirst($currentPeriod->status) }}</span>
        </div>
        @endif
    </div>

    @if(session('success'))<div class="mb-4 bg-green-50 border border-green-200 rounded-lg px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="mb-4 bg-red-50 border border-red-200 rounded-lg px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="mb-4 bg-red-50 border border-red-200 rounded-lg px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif

    @permission('manage_fiscal_periods')
    <form method="POST" action="{{ route('admin.accounting.fiscal-periods.years.store') }}" class="mb-6 bg-white border border-gray-200 rounded-xl shadow-sm p-4 flex flex-wrap items-end gap-3">
        @csrf
        <div>
            <label class="block text-xs font-semibold text-gray-600 mb-1">Name</label>
            <input type="text" name="name" value="{{ old('name', 'FY' . (now()->year + 1)) }}" class="border border-gray-300 rounded-lg px-3 py-2 text-sm w-36" required>
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-600 mb-1">Start date</label>
            <input type="date" name="start_date" value="{{ old('start_date', (now()->year + 1) . '-01-01') }}" class="border border-gray-300 rounded-lg px-3 py-2 text-sm" required>
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-600 mb-1">End date</label>
            <input type="date" name="end_date" value="{{ old('end_date', (now()->year + 1) . '-12-31') }}" class="border border-gray-300 rounded-lg px-3 py-2 text-sm" required>
        </div>
        <button class="bg-red-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-red-700">Create Fiscal Year</button>
        <p class="text-xs text-gray-400 w-full">Monthly periods are generated automatically. Migrating from another system? <a href="{{ route('admin.accounting.opening-balances.index') }}" class="text-red-600 hover:underline">Post opening balances</a>.</p>
    </form>
    @endpermission

    @forelse($years as $year)
    <div class="mb-6 bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
        <div class="px-4 py-3 border-b border-gray-200 bg-gray-50 flex items-center justify-between">
            <div>
                <span class="font-semibold text-gray-900">{{ $year->name }}</span>
                <span class="text-xs text-gray-500 ml-2">{{ $year->start_date->format('d M Y') }} – {{ $year->end_date->format('d M Y') }}</span>
            </div>
            <div class="flex items-center gap-3">
                @if($year->isClosed() && $year->net_profit !== null)
                <span class="text-xs text-gray-500">Net {{ $year->net_profit >= 0 ? 'profit' : 'loss' }}: <span class="font-semibold {{ $year->net_profit >= 0 ? 'text-green-700' : 'text-red-700' }}">TZS {{ number_format(abs($year->net_profit), 2) }}</span></span>
                @endif
                @permission('manage_fiscal_periods')
                @if($year->isClosed())
                <form method="POST" action="{{ route('admin.accounting.fiscal-periods.years.reopen', $year) }}" onsubmit="return confirm('Reopen {{ $year->name }}? Its closing entry will be reversed.')">
                    @csrf <button class="text-xs text-amber-600 hover:underline">Reopen year</button>
                </form>
                @else
                <a href="{{ route('admin.accounting.fiscal-periods.years.close-preview', $year) }}" class="text-xs text-red-600 hover:underline">Year-end close…</a>
                @endif
                @endpermission
                <span class="inline-flex px-2 py-0.5 rounded text-xs font-semibold {{ $year->isClosed() ? 'bg-gray-200 text-gray-700' : 'bg-green-50 text-green-700' }}">{{ ucfirst($year->status) }}</span>
            </div>
        </div>
        <table class="w-full text-sm">
            <thead class="border-b border-gray-200">
                <tr>
                    <th class="text-left px-4 py-2 font-semibold text-gray-600">Period</th>
                    <th class="text-left px-4 py-2 font-semibold text-gray-600">Dates</th>
                    <th class="text-right px-4 py-2 font-semibold text-gray-600">Posted entries</th>
                    <th class="text-right px-4 py-2 font-semibold text-gray-600">Total debits (TZS)</th>
                    <th class="text-right px-4 py-2 font-semibold text-gray-600">Drafts</th>
                    <th class="text-center px-4 py-2 font-semibold text-gray-600">Status</th>
                    <th class="px-4 py-2"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($year->periods as $period)
                @php $t = $totals[$period->id]; @endphp
                <tr class="hover:bg-gray-50 {{ $currentPeriod?->id === $period->id ? 'bg-amber-50/40' : '' }}">
                    <td class="px-4 py-2 font-medium text-gray-900">{{ $period->name }}</td>
                    <td class="px-4 py-2 text-xs text-gray-500">{{ $period->start_date->format('d M') }} – {{ $period->end_date->format('d M Y') }}</td>
                    <td class="px-4 py-2 text-right text-gray-700">{{ $t['entries'] }}</td>
                    <td class="px-4 py-2 text-right text-gray-700">{{ number_format($t['debit'], 2) }}</td>
                    <td class="px-4 py-2 text-right {{ $t['drafts'] ? 'text-amber-600 font-semibold' : 'text-gray-400' }}">{{ $t['drafts'] }}</td>
                    <td class="px-4 py-2 text-center">
                        @if($period->isClosed())
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-red-50 text-red-700" title="Closed {{ $period->closed_at?->format('d M Y H:i') }} by {{ $period->closedBy?->name }}">Closed</span>
                        @else
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-green-50 text-green-700">Open</span>
                        @endif
                    </td>
                    <td class="px-4 py-2 text-right">
                        @permission('manage_fiscal_periods')
                        @if($period->isClosed())
                            @unless($year->isClosed())
                            <form method="POST" action="{{ route('admin.accounting.fiscal-periods.reopen', $period) }}" class="inline"
                                  onsubmit="var r = prompt('Reason for reopening {{ $period->name }}?'); if (!r) return false; this.reason.value = r; return true;">
                                @csrf <input type="hidden" name="reason">
                                <button class="text-xs text-amber-600 hover:underline">Reopen</button>
                            </form>
                            @endunless
                        @else
                            <form method="POST" action="{{ route('admin.accounting.fiscal-periods.close', $period) }}" class="inline" onsubmit="return confirm('Close {{ $period->name }}? Postings in it will be blocked.')">
                                @csrf
                                <button class="text-xs text-red-600 hover:underline">Close period</button>
                            </form>
                        @endif
                        @endpermission
                    </td>
                </tr>
                @if($period->reopen_reason && ! $period->isClosed())
                <tr><td colspan="7" class="px-4 pb-2 text-xs text-gray-400">Reopened {{ $period->reopened_at?->format('d M Y') }}: {{ $period->reopen_reason }}</td></tr>
                @endif
                @endforeach
            </tbody>
        </table>
    </div>
    @empty
    <div class="bg-white border border-gray-200 rounded-xl p-10 text-center text-gray-400">No fiscal years yet. Create one above.</div>
    @endforelse
</x-admin-layout>
