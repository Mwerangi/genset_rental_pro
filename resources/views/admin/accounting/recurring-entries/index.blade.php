<x-admin-layout>
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Accruals, Prepayments & Recurring Entries</h1>
        <p class="text-gray-500 mt-1">Schedule entries that post automatically when run: recurring journals, accruals that reverse themselves the next day, and prepayments amortised monthly.</p>
    </div>

    @if(session('success'))<div class="mb-4 bg-green-50 border border-green-200 rounded-lg px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="mb-4 bg-red-50 border border-red-200 rounded-lg px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="mb-4 bg-red-50 border border-red-200 rounded-lg px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif

    @permission('manage_accounts')
    <form method="POST" action="{{ route('admin.accounting.recurring-entries.run') }}" class="bg-white border border-gray-200 rounded-xl shadow-sm p-4 mb-6 flex items-end gap-3">
        @csrf
        <div>
            <label class="block text-xs font-semibold text-gray-600 mb-1">Post everything due up to</label>
            <input type="date" name="up_to" value="{{ $today->toDateString() }}" class="border border-gray-300 rounded-lg px-3 py-2 text-sm" required>
        </div>
        <button class="bg-gray-900 hover:bg-gray-700 text-white text-sm font-semibold px-4 py-2 rounded-lg">Run Due Entries</button>
        <span class="text-sm {{ $dueCount ? 'text-amber-700' : 'text-gray-500' }}">{{ $dueCount }} item(s) due today</span>
    </form>
    @endpermission

    <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden mb-6">
        <h2 class="font-semibold px-4 py-3 border-b border-gray-200">Templates</h2>
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-600 text-xs"><tr>
                <th class="text-left px-4 py-2">Name</th><th class="text-left px-4 py-2">Type</th><th class="text-left px-4 py-2">Frequency</th>
                <th class="text-left px-4 py-2">Next run</th><th class="text-right px-4 py-2">Amount</th><th class="text-left px-4 py-2">Left</th><th class="text-left px-4 py-2">Status</th><th></th>
            </tr></thead>
            <tbody class="divide-y divide-gray-100">
            @forelse($templates as $t)
                <tr class="{{ $t->is_active ? '' : 'text-gray-400' }}">
                    <td class="px-4 py-2">{{ $t->name }}@if($t->auto_reverse) <span class="text-xs bg-blue-50 text-blue-700 rounded px-1.5">auto-reverses</span>@endif</td>
                    <td class="px-4 py-2">{{ \App\Models\RecurringTemplate::KINDS[$t->kind] ?? $t->kind }}</td>
                    <td class="px-4 py-2">{{ ucfirst($t->frequency) }}</td>
                    <td class="px-4 py-2">{{ $t->next_run_date->format('d M Y') }}</td>
                    <td class="px-4 py-2 text-right">{{ $t->kind === 'prepayment' ? number_format($t->total_amount, 2) . ' total' : number_format($t->monthlyAmount(), 2) }}</td>
                    <td class="px-4 py-2">{{ $t->runs_remaining ?? '—' }}</td>
                    <td class="px-4 py-2 text-xs">{{ $t->is_active ? 'Active' : ($t->isFinished() ? 'Completed' : 'Paused') }}</td>
                    <td class="px-4 py-2 text-right">
                        @permission('manage_accounts')
                        @unless($t->isFinished())
                        <form method="POST" action="{{ route('admin.accounting.recurring-entries.toggle', $t) }}">@csrf<button class="text-xs text-red-600 hover:underline">{{ $t->is_active ? 'Pause' : 'Resume' }}</button></form>
                        @endunless
                        @endpermission
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="px-4 py-6 text-center text-gray-500">No templates yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @permission('manage_accounts')
    <div class="grid md:grid-cols-2 gap-6 mb-6">
        <form method="POST" action="{{ route('admin.accounting.recurring-entries.store') }}" class="bg-white border border-gray-200 rounded-xl shadow-sm p-4 grid grid-cols-2 gap-3">
            @csrf
            <h2 class="col-span-2 font-semibold text-gray-900">New recurring / accrual template</h2>
            <div class="col-span-2"><label class="block text-xs font-semibold text-gray-600 mb-1">Name</label><input name="name" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" required></div>
            <div><label class="block text-xs font-semibold text-gray-600 mb-1">Type</label>
                <select name="kind" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"><option value="recurring">Recurring entry</option><option value="accrual">Accrual</option></select></div>
            <div><label class="block text-xs font-semibold text-gray-600 mb-1">Frequency</label>
                <select name="frequency" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"><option value="monthly">Monthly</option><option value="quarterly">Quarterly</option><option value="yearly">Yearly</option></select></div>
            <div><label class="block text-xs font-semibold text-gray-600 mb-1">Debit account</label>
                <select name="debit_account" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">@foreach($accounts as $a)<option value="{{ $a->code }}">{{ $a->code }} {{ $a->name }}</option>@endforeach</select></div>
            <div><label class="block text-xs font-semibold text-gray-600 mb-1">Credit account</label>
                <select name="credit_account" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">@foreach($accounts as $a)<option value="{{ $a->code }}" @selected($a->code === '2140')>{{ $a->code }} {{ $a->name }}</option>@endforeach</select></div>
            <div><label class="block text-xs font-semibold text-gray-600 mb-1">Amount</label><input type="number" step="0.01" min="0.01" name="amount" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" required></div>
            <div><label class="block text-xs font-semibold text-gray-600 mb-1">First run date</label><input type="date" name="next_run_date" value="{{ $today->copy()->endOfMonth()->toDateString() }}" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" required></div>
            <div><label class="block text-xs font-semibold text-gray-600 mb-1">End date (optional)</label><input type="date" name="end_date" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></div>
            <label class="flex items-center gap-2 text-sm mt-5"><input type="checkbox" name="auto_reverse" value="1"> Auto-reverse next day</label>
            <div class="col-span-2"><button class="bg-red-600 hover:bg-red-700 text-white text-sm font-semibold px-5 py-2 rounded-lg">Save Template</button></div>
        </form>

        <form method="POST" action="{{ route('admin.accounting.recurring-entries.prepayment') }}" class="bg-white border border-gray-200 rounded-xl shadow-sm p-4 grid grid-cols-2 gap-3">
            @csrf
            <h2 class="col-span-2 font-semibold text-gray-900">New prepayment (e.g. annual insurance)</h2>
            <p class="col-span-2 text-xs text-gray-500">Posts Dr Prepaid Expenses (1170) / Cr the payment account now, then expenses it in equal monthly instalments.</p>
            <div class="col-span-2"><label class="block text-xs font-semibold text-gray-600 mb-1">Description</label><input name="name" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" required></div>
            <div><label class="block text-xs font-semibold text-gray-600 mb-1">Payment date</label><input type="date" name="payment_date" value="{{ $today->toDateString() }}" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" required></div>
            <div><label class="block text-xs font-semibold text-gray-600 mb-1">Total amount</label><input type="number" step="0.01" min="0.01" name="amount" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" required></div>
            <div><label class="block text-xs font-semibold text-gray-600 mb-1">Spread over (months)</label><input type="number" name="months" value="12" min="2" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" required></div>
            <div><label class="block text-xs font-semibold text-gray-600 mb-1">Paid from</label>
                <select name="payment_account" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">@foreach($cashAccounts as $a)<option value="{{ $a->code }}">{{ $a->code }} {{ $a->name }}</option>@endforeach</select></div>
            <div class="col-span-2"><label class="block text-xs font-semibold text-gray-600 mb-1">Expense account</label>
                <select name="expense_account" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">@foreach($accounts->where('type', 'expense') as $a)<option value="{{ $a->code }}" @selected($a->code === '5240')>{{ $a->code }} {{ $a->name }}</option>@endforeach</select></div>
            <div class="col-span-2"><button class="bg-red-600 hover:bg-red-700 text-white text-sm font-semibold px-5 py-2 rounded-lg">Post & Schedule</button></div>
        </form>
    </div>
    @endpermission

    <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
        <h2 class="font-semibold px-4 py-3 border-b border-gray-200">Recent runs</h2>
        <table class="w-full text-sm"><tbody class="divide-y divide-gray-100">
        @forelse($runs as $r)
            <tr>
                <td class="px-4 py-1.5">{{ $r->run_date->format('d M Y') }}</td>
                <td class="px-4 py-1.5">{{ $r->template?->name }}</td>
                <td class="px-4 py-1.5">@if($r->journalEntry)<a class="text-red-600 hover:underline" href="{{ route('admin.accounting.journal-entries.show', $r->journalEntry) }}">{{ $r->journalEntry->entry_number }}</a>@endif</td>
                <td class="px-4 py-1.5 text-xs text-gray-500">
                    @if($r->reversalEntry) reversed {{ $r->reversal_date->format('d M') }} by <a class="text-red-600 hover:underline" href="{{ route('admin.accounting.journal-entries.show', $r->reversalEntry) }}">{{ $r->reversalEntry->entry_number }}</a>
                    @elseif($r->reversal_date) reversal due {{ $r->reversal_date->format('d M Y') }} @endif
                </td>
            </tr>
        @empty
            <tr><td class="px-4 py-4 text-center text-gray-500">Nothing has run yet.</td></tr>
        @endforelse
        </tbody></table>
    </div>
</x-admin-layout>
