<x-admin-layout>
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Statement of Changes in Equity</h1>
        <p class="text-sm text-gray-500 mt-0.5">Owner capital, drawings and retained earnings, from posted journal entries</p>
    </div>

    @if(session('success'))<div class="mb-4 bg-green-50 border border-green-200 rounded-lg px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="mb-4 bg-red-50 border border-red-200 rounded-lg px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="mb-4 bg-red-50 border border-red-200 rounded-lg px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif

    <form method="GET" class="bg-white border border-gray-200 rounded-xl shadow-sm p-4 mb-5 flex flex-wrap gap-3 items-end">
        <div><label class="block text-xs font-medium text-gray-600 mb-1">From</label><input type="date" name="from" value="{{ $from }}" class="border border-gray-300 rounded-lg px-3 py-2 text-sm"></div>
        <div><label class="block text-xs font-medium text-gray-600 mb-1">To</label><input type="date" name="to" value="{{ $to }}" class="border border-gray-300 rounded-lg px-3 py-2 text-sm"></div>
        <button class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700">Run Report</button>
    </form>

    @php $fmt = fn ($n) => $n < 0 ? '(' . number_format(abs($n), 2) . ')' : number_format($n, 2); @endphp

    <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden mb-6">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-200 text-gray-600">
                <tr><th class="text-left px-4 py-2"></th><th class="text-right px-4 py-2">Owner's Capital</th><th class="text-right px-4 py-2">Drawings</th><th class="text-right px-4 py-2">Retained Earnings</th><th class="text-right px-4 py-2">Total Equity</th></tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
            @foreach($statement['rows'] as $r)
                <tr class="{{ ! empty($r['strong']) ? 'bg-gray-50 font-bold' : '' }}">
                    <td class="px-4 py-2">{{ $r['label'] }}</td>
                    <td class="px-4 py-2 text-right">{{ $fmt($r['capital']) }}</td>
                    <td class="px-4 py-2 text-right">{{ $fmt($r['drawings']) }}</td>
                    <td class="px-4 py-2 text-right">{{ $fmt($r['re']) }}</td>
                    <td class="px-4 py-2 text-right">{{ $fmt($r['capital'] + $r['drawings'] + $r['re']) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <div class="px-4 py-2 text-xs {{ $statement['reconciled'] ? 'text-green-600' : 'text-red-600' }}">
            {{ $statement['reconciled'] ? 'Reconciles to the ledger: closing equity ' . number_format($statement['total'], 2) . ' matches the Balance Sheet.' : 'Does not reconcile to the ledger — check for entries in locked or inconsistent periods.' }}
        </div>
    </div>

    @permission('manage_accounts')
    <div class="grid md:grid-cols-2 gap-6">
        <form method="POST" action="{{ route('admin.accounting.owner-equity.store') }}" class="bg-white border border-gray-200 rounded-xl shadow-sm p-4 grid grid-cols-2 gap-3">
            @csrf
            <h2 class="col-span-2 font-semibold text-gray-900">Record owner capital / drawings</h2>
            <div><label class="block text-xs font-semibold text-gray-600 mb-1">Type</label>
                <select name="type" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"><option value="contribution">Capital contribution (cash in)</option><option value="drawing">Drawing (cash out)</option></select></div>
            <div><label class="block text-xs font-semibold text-gray-600 mb-1">Date</label><input type="date" name="entry_date" value="{{ now()->toDateString() }}" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" required></div>
            <div><label class="block text-xs font-semibold text-gray-600 mb-1">Cash / bank account</label>
                <select name="account_id" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">@foreach($cashAccounts as $a)<option value="{{ $a->id }}">{{ $a->code }} {{ $a->name }}</option>@endforeach</select></div>
            <div><label class="block text-xs font-semibold text-gray-600 mb-1">Amount</label><input type="number" step="0.01" min="0.01" name="amount" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" required></div>
            <div class="col-span-2"><label class="block text-xs font-semibold text-gray-600 mb-1">Description</label><input name="description" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></div>
            <div class="col-span-2"><button class="bg-red-600 hover:bg-red-700 text-white text-sm font-semibold px-5 py-2 rounded-lg">Post</button></div>
        </form>

        <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
            <h2 class="font-semibold px-4 py-3 border-b border-gray-200">Recent owner transactions</h2>
            <table class="w-full text-sm"><tbody class="divide-y divide-gray-100">
            @forelse($transactions as $t)
                <tr><td class="px-4 py-1.5">{{ $t->entry_date->format('d M Y') }}</td>
                    <td class="px-4 py-1.5"><a class="text-red-600 hover:underline" href="{{ route('admin.accounting.journal-entries.show', $t) }}">{{ $t->entry_number }}</a> {{ $t->description }}</td>
                    <td class="px-4 py-1.5 text-right">{{ number_format($t->lines->sum('debit'), 2) }}</td></tr>
            @empty
                <tr><td class="px-4 py-4 text-center text-gray-500">None yet.</td></tr>
            @endforelse
            </tbody></table>
        </div>
    </div>
    @endpermission
</x-admin-layout>
