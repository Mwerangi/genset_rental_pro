<x-admin-layout>
    <div class="mb-6 flex items-start justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Budget vs Actual</h1>
            <p class="text-sm text-gray-500 mt-0.5">Compares your monthly budgets with posted journal entries. Green is favourable, red is unfavourable.</p>
        </div>
        @permission('manage_accounts')
        <a href="{{ route('admin.accounting.budgets.edit', ['year' => $year]) }}" class="bg-red-600 hover:bg-red-700 text-white text-sm font-semibold px-4 py-2 rounded-lg">Edit {{ $year }} Budget</a>
        @endpermission
    </div>
    @if(session('success'))<div class="mb-4 bg-green-50 border border-green-200 rounded-lg px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>@endif

    @php $months = [1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'May',6=>'Jun',7=>'Jul',8=>'Aug',9=>'Sep',10=>'Oct',11=>'Nov',12=>'Dec']; $fmt = fn ($n) => $n < 0 ? '(' . number_format(abs($n), 0) . ')' : number_format($n, 0); @endphp
    <form method="GET" class="bg-white border border-gray-200 rounded-xl shadow-sm p-4 mb-5 flex flex-wrap gap-3 items-end">
        <div><label class="block text-xs font-medium text-gray-600 mb-1">Year</label><input type="number" name="year" value="{{ $year }}" class="w-24 border border-gray-300 rounded-lg px-3 py-2 text-sm"></div>
        <div><label class="block text-xs font-medium text-gray-600 mb-1">From</label><select name="from_month" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">@foreach($months as $k=>$v)<option value="{{ $k }}" @selected($k==$m1)>{{ $v }}</option>@endforeach</select></div>
        <div><label class="block text-xs font-medium text-gray-600 mb-1">To</label><select name="to_month" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">@foreach($months as $k=>$v)<option value="{{ $k }}" @selected($k==$m2)>{{ $v }}</option>@endforeach</select></div>
        <button class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium">Run Report</button>
    </form>

    <div class="grid grid-cols-3 gap-4 mb-6">
        @foreach([['Revenue', 'revenue'], ['Expenses', 'expense'], ['Net profit', 'profit']] as [$l, $k])
        <div class="bg-white border border-gray-200 rounded-xl p-4">
            <p class="text-xs text-gray-500">{{ $l }}</p>
            <p class="text-lg font-bold">{{ $fmt($totals[$k]['actual']) }}</p>
            <p class="text-xs text-gray-500">Budget {{ $fmt($totals[$k]['budget']) }}</p>
        </div>
        @endforeach
    </div>

    @foreach(['revenue' => 'Revenue', 'expense' => 'Expenses'] as $type => $title)
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden mb-6">
        <h2 class="font-semibold px-4 py-3 border-b border-gray-200">{{ $title }}</h2>
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-xs text-gray-600"><tr><th class="text-left px-4 py-2">Account</th><th class="text-right px-4">Budget</th><th class="text-right px-4">Actual</th><th class="text-right px-4">Variance</th><th class="text-right px-4">% used</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
            @forelse($rows[$type] as $r)
                <tr>
                    <td class="px-4 py-2"><span class="font-mono text-gray-500">{{ $r['account']->code }}</span> {{ $r['account']->name }}</td>
                    <td class="px-4 text-right">{{ $fmt($r['budget']) }}</td>
                    <td class="px-4 text-right">{{ $fmt($r['actual']) }}</td>
                    <td class="px-4 text-right font-semibold {{ $r['variance'] < 0 ? 'text-red-700' : 'text-green-700' }}">{{ $fmt($r['variance']) }}</td>
                    <td class="px-4 text-right">{{ $r['pct'] === null ? '—' : $r['pct'] . '%' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-4 text-center text-gray-500">No budget or activity.</td></tr>
            @endforelse
            </tbody>
            <tfoot class="border-t-2 font-bold"><tr><td class="px-4 py-2">Total</td><td class="px-4 text-right">{{ $fmt($totals[$type]['budget']) }}</td><td class="px-4 text-right">{{ $fmt($totals[$type]['actual']) }}</td><td></td><td></td></tr></tfoot>
        </table>
    </div>
    @endforeach
</x-admin-layout>
