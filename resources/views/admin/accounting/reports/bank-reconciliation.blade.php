<x-admin-layout>
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Bank Reconciliation Statement</h1>
        <p class="text-sm text-gray-500 mt-0.5">Proves the ledger balance of a bank account against the bank statement balance</p>
    </div>

    <form method="GET" class="bg-white border border-gray-200 rounded-xl shadow-sm p-4 mb-5 flex flex-wrap gap-3 items-end">
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Bank account</label>
            <select name="bank_account_id" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
                @foreach($accounts as $a)<option value="{{ $a->id }}" @selected($bank?->id === $a->id)>{{ $a->name }}</option>@endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">As at</label>
            <input type="date" name="as_of" value="{{ $asOf }}" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Closing balance per bank statement</label>
            <input type="number" step="0.01" name="statement_balance" value="{{ request('statement_balance') }}" placeholder="optional" class="border border-gray-300 rounded-lg px-3 py-2 text-sm w-56 text-right">
        </div>
        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700">Run Report</button>
    </form>

    @if(! $rec)
        <p class="text-sm text-gray-500">No active bank accounts.</p>
    @else
    @php
        $fmt = fn ($n) => $n < 0 ? '(' . number_format(abs($n), 2) . ')' : number_format($n, 2);
        $cls = fn ($n) => $n < 0 ? 'text-red-700' : 'text-gray-900';
        $hasStmt = $rec['statement_balance'] !== null;
    @endphp

    <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden mb-6 max-w-4xl">
        <table class="w-full text-sm">
            <tbody class="divide-y divide-gray-100">
                <tr class="bg-gray-50"><td colspan="3" class="px-4 py-2 font-semibold text-gray-700">{{ $bank->name }} — as at {{ \Carbon\Carbon::parse($asOf)->format('d M Y') }}</td></tr>
                <tr>
                    <td class="px-4 py-2 font-medium">Balance per bank statement @unless($hasStmt)<span class="text-xs text-gray-400 font-normal">(not entered — expected figure shown)</span>@endunless</td>
                    <td></td>
                    <td class="px-4 py-2 text-right font-mono font-bold">{{ $fmt($hasStmt ? $rec['statement_balance'] : $rec['expected_bank']) }}</td>
                </tr>

                <tr class="bg-amber-50/50"><td colspan="3" class="px-4 py-2 text-xs font-semibold text-gray-600 uppercase">Less: bank lines not yet in the books (reconcile or post them)</td></tr>
                @forelse($rec['bank_only'] as $i)
                <tr>
                    <td class="px-4 py-1.5 pl-8 text-gray-700"><a href="{{ route('admin.accounting.bank-statements.show', $i['statement_id']) }}" class="text-blue-600 hover:underline">{{ $i['date']->format('d M Y') }} · {{ $i['desc'] }}</a> <span class="text-xs text-gray-400">{{ $i['kind'] }}</span></td>
                    <td class="px-4 py-1.5 text-right font-mono {{ $cls(-$i['amount']) }}">{{ $fmt(-$i['amount']) }}</td><td></td>
                </tr>
                @empty
                <tr><td class="px-4 py-1.5 pl-8 text-gray-400 italic" colspan="3">None</td></tr>
                @endforelse

                <tr class="bg-amber-50/50"><td colspan="3" class="px-4 py-2 text-xs font-semibold text-gray-600 uppercase">Add / less: book entries not yet cleared by the bank</td></tr>
                @forelse($rec['book_only'] as $i)
                <tr>
                    <td class="px-4 py-1.5 pl-8 text-gray-700">{{ $i['date']->format('d M Y') }} · {{ $i['ref'] }} {{ $i['desc'] }} <span class="text-xs text-gray-400">{{ $i['kind'] }}</span></td>
                    <td class="px-4 py-1.5 text-right font-mono {{ $cls($i['amount']) }}">{{ $fmt($i['amount']) }}</td><td></td>
                </tr>
                @empty
                <tr><td class="px-4 py-1.5 pl-8 text-gray-400 italic" colspan="3">None</td></tr>
                @endforelse

                <tr class="bg-gray-50">
                    <td class="px-4 py-2 font-semibold">Adjusted bank balance</td><td></td>
                    <td class="px-4 py-2 text-right font-mono font-bold">{{ $fmt(($hasStmt ? $rec['statement_balance'] : $rec['expected_bank']) + $rec['book_only_total'] - $rec['bank_only_total']) }}</td>
                </tr>
                <tr>
                    <td class="px-4 py-2 font-semibold">Balance per general ledger</td><td></td>
                    <td class="px-4 py-2 text-right font-mono font-bold">{{ $fmt($rec['gl_balance']) }}</td>
                </tr>
                <tr class="{{ $hasStmt ? (abs($rec['difference']) < 0.01 ? 'bg-green-50' : 'bg-red-50') : '' }}">
                    <td class="px-4 py-2 font-semibold">Unexplained difference</td><td></td>
                    <td class="px-4 py-2 text-right font-mono font-bold">
                        @if($hasStmt){{ $fmt($rec['difference']) }} {{ abs($rec['difference']) < 0.01 ? '✓ Reconciled' : '✗ Investigate' }}@else <span class="text-gray-400 font-normal text-xs">enter statement balance</span>@endif
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <p class="text-xs text-gray-500 max-w-4xl">Items disappear from the lists as they are reconciled on the Bank Statements page. Only entries with a posted journal entry are treated as "in the books".</p>
    @endif
</x-admin-layout>
