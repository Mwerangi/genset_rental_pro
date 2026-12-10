<x-admin-layout>
    <div class="mb-6">
        <a href="{{ route('admin.accounting.budgets.index', ['year' => $year, 'to_month' => 12]) }}" class="text-xs text-gray-500 hover:text-red-600">&larr; Budget vs Actual</a>
        <h1 class="text-2xl font-bold text-gray-900 mt-1">Edit {{ $year }} Budget</h1>
        <p class="text-gray-500 mt-1">Enter a monthly amount per account. Leave blank or 0 for no budget. Revenue accounts are targets, expense accounts are limits.</p>
    </div>
    @if($errors->any())<div class="mb-4 bg-red-50 border border-red-200 rounded-lg px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ route('admin.accounting.budgets.update') }}">
        @csrf
        <input type="hidden" name="year" value="{{ $year }}">
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-x-auto mb-4">
            <table class="text-sm">
                <thead class="bg-gray-50 text-xs text-gray-600"><tr><th class="text-left px-3 py-2 min-w-56">Account</th>@foreach(range(1,12) as $m)<th class="px-1 py-2">{{ date('M', mktime(0,0,0,$m,1)) }}</th>@endforeach</tr></thead>
                <tbody class="divide-y divide-gray-100">
                @foreach($accounts as $a)
                    <tr><td class="px-3 py-1"><span class="font-mono text-gray-500">{{ $a->code }}</span> {{ $a->name }}</td>
                    @foreach(range(1,12) as $m)
                        <td class="px-1 py-1"><input type="number" step="1" min="0" name="budget[{{ $a->id }}][{{ $m }}]" value="{{ isset($values[$a->id][$m]) ? (float) $values[$a->id][$m] : '' }}" class="w-24 border border-gray-200 rounded px-1 py-1 text-right text-xs"></td>
                    @endforeach</tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <button class="bg-red-600 hover:bg-red-700 text-white text-sm font-semibold px-5 py-2 rounded-lg">Save Budget</button>
    </form>
</x-admin-layout>
