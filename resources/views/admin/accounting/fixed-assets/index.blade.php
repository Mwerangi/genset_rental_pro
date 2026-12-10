<x-admin-layout>
    <div class="mb-6 flex items-start justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Fixed Assets & Depreciation</h1>
            <p class="text-gray-500 mt-1">Straight-line depreciation. Each monthly run posts Dr Depreciation Expense (5260) / Cr Accumulated Depreciation (1230).</p>
        </div>
        @permission('manage_accounts')
        <a href="{{ route('admin.accounting.fixed-assets.create') }}" class="bg-red-600 hover:bg-red-700 text-white text-sm font-semibold px-4 py-2 rounded-lg">+ Register Asset</a>
        @endpermission
    </div>

    @if(session('success'))<div class="mb-4 bg-green-50 border border-green-200 rounded-lg px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="mb-4 bg-red-50 border border-red-200 rounded-lg px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>@endif

    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        @foreach([['Total Cost', $totals['cost']], ['Accumulated Depreciation', $totals['accum']], ['Net Book Value', $totals['nbv']], ['Monthly Charge', $totals['monthly']]] as [$label, $val])
        <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
            <div class="text-xs text-gray-500">{{ $label }}</div>
            <div class="text-lg font-bold text-gray-900">{{ number_format($val, 2) }}</div>
        </div>
        @endforeach
    </div>

    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-4 mb-6">
        <h2 class="font-semibold text-gray-900 mb-2">Depreciation Run</h2>
        @if(count($pending))
            <p class="text-sm text-gray-600 mb-3">Pending months up to {{ $upTo->format('d M Y') }}:</p>
            <table class="w-full text-sm mb-3">
                <thead class="text-gray-500 text-xs"><tr><th class="text-left py-1">Month end</th><th class="text-left">Assets</th><th class="text-right">Amount</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                @foreach($pending as $date => $rows)
                    <tr><td class="py-1">{{ \Carbon\Carbon::parse($date)->format('M Y') }}</td><td>{{ count($rows) }}</td><td class="text-right">{{ number_format(array_sum(array_column($rows, 'amount')), 2) }}</td></tr>
                @endforeach
                </tbody>
            </table>
        @else
            <p class="text-sm text-gray-500 mb-3">All depreciation is up to date through {{ $upTo->format('d M Y') }}.</p>
        @endif
        @permission('manage_accounts')
        <form method="POST" action="{{ route('admin.accounting.fixed-assets.run') }}" class="flex items-end gap-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Depreciate up to (month end)</label>
                <input type="date" name="up_to" value="{{ $upTo->toDateString() }}" class="border border-gray-300 rounded-lg px-3 py-2 text-sm" required>
            </div>
            <button class="bg-gray-900 hover:bg-gray-700 text-white text-sm font-semibold px-4 py-2 rounded-lg" @disabled(! count($pending))>Run Depreciation</button>
        </form>
        @endpermission
    </div>

    <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-200 text-gray-600">
                <tr>
                    <th class="text-left px-4 py-2">Asset</th><th class="text-left px-4 py-2">Category</th><th class="text-left px-4 py-2">Start</th>
                    <th class="text-right px-4 py-2">Cost</th><th class="text-right px-4 py-2">Life</th><th class="text-right px-4 py-2">Monthly</th>
                    <th class="text-right px-4 py-2">Accum. Dep.</th><th class="text-right px-4 py-2">NBV</th><th class="text-left px-4 py-2">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
            @forelse($assets as $a)
                <tr>
                    <td class="px-4 py-2"><a href="{{ route('admin.accounting.fixed-assets.show', $a) }}" class="text-red-600 font-semibold hover:underline">{{ $a->asset_number }}</a> {{ $a->name }}</td>
                    <td class="px-4 py-2">{{ \App\Models\FixedAsset::CATEGORIES[$a->category][0] ?? $a->category }}</td>
                    <td class="px-4 py-2">{{ $a->depreciation_start_date->format('d M Y') }}</td>
                    <td class="px-4 py-2 text-right">{{ number_format($a->cost, 2) }}</td>
                    <td class="px-4 py-2 text-right">{{ $a->useful_life_months }} mo</td>
                    <td class="px-4 py-2 text-right">{{ number_format($a->monthly_depreciation, 2) }}</td>
                    <td class="px-4 py-2 text-right">{{ number_format($a->accumulated_depreciation, 2) }}</td>
                    <td class="px-4 py-2 text-right font-semibold">{{ number_format($a->net_book_value, 2) }}</td>
                    <td class="px-4 py-2 text-xs">{{ ucfirst(str_replace('_', ' ', $a->status)) }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="px-4 py-6 text-center text-gray-500">No assets registered yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-admin-layout>
