<x-admin-layout>
    <div class="mb-6 flex items-center justify-between">
        <div>
            <a href="{{ route('admin.accounting.customer-deposits.index') }}" class="text-sm text-gray-500 hover:text-gray-700">← Customer Deposits</a>
            <h1 class="text-2xl font-bold text-gray-900 mt-2">{{ $deposit->deposit_number }}</h1>
            <p class="text-sm text-gray-500 mt-1">{{ $deposit->client?->display_name }} · {{ $deposit->credit_note_id ? 'credit balance from '.$deposit->reference : 'received '.$deposit->received_date->format('d M Y').' into '.$deposit->bankAccount?->name }}</p>
        </div>
        @permission('manage_accounts')
        @if($deposit->status === 'open' && $deposit->applications->isEmpty() && !$deposit->credit_note_id)
        <form method="POST" action="{{ route('admin.accounting.customer-deposits.void', $deposit) }}" data-confirm-title="Void deposit?" data-confirm-text="The ledger entry will be reversed." data-confirm-button="Void" data-confirm-color="#dc2626">
            @csrf
            <button type="submit" class="px-4 py-2 border border-red-200 text-red-600 rounded-lg text-sm font-medium hover:bg-red-50">Void</button>
        </form>
        @endif
        @endpermission
    </div>

    @if(session('success'))<div class="mb-4 bg-green-50 border border-green-200 rounded-lg px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="mb-4 bg-red-50 border border-red-200 rounded-lg px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="mb-4 bg-red-50 border border-red-200 rounded-lg px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif

    <div class="grid grid-cols-4 gap-4 mb-5">
        @foreach([['Deposited',$deposit->amount],['Applied to invoices',$deposit->amount_applied],['Refunded',$deposit->amount_refunded],['Balance held',$deposit->balance]] as [$l,$v])
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-4">
            <p class="text-xs text-gray-500">{{ $l }}</p>
            <p class="text-xl font-bold text-gray-900 mt-1">Tsh {{ number_format($v, 0) }}</p>
        </div>
        @endforeach
    </div>

    @permission('manage_accounts')
    @if($deposit->status === 'open' && $deposit->balance > 0)
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-5">
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5">
            <p class="font-semibold text-gray-800 mb-1">Apply to an invoice</p>
            <p class="text-xs text-gray-500 mb-3">Dr Customer Deposits / Cr Accounts Receivable. The invoice's paid amount increases.</p>
            @if($invoices->isEmpty())
                <p class="text-sm text-gray-400">No outstanding TZS invoices for this client.</p>
            @else
            <form method="POST" action="{{ route('admin.accounting.customer-deposits.apply', $deposit) }}" class="space-y-3">
                @csrf
                <select name="invoice_id" id="applyInvoice" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    @foreach($invoices as $inv)
                    @php $out = (float)$inv->total_amount - (float)$inv->amount_paid; @endphp
                    <option value="{{ $inv->id }}" data-out="{{ min($out, $deposit->balance) }}">{{ $inv->invoice_number }} — outstanding Tsh {{ number_format($out, 0) }}</option>
                    @endforeach
                </select>
                <input type="number" step="0.01" min="0.01" max="{{ $deposit->balance }}" name="amount" id="applyAmount" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                <button class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700">Apply Deposit</button>
            </form>
            @endif
        </div>
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5">
            <p class="font-semibold text-gray-800 mb-1">Refund to client</p>
            <p class="text-xs text-gray-500 mb-3">Dr Customer Deposits / Cr Bank. Use when the client will not use the deposit.</p>
            <form method="POST" action="{{ route('admin.accounting.customer-deposits.refund', $deposit) }}" class="space-y-3">
                @csrf
                <select name="bank_account_id" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    @foreach($banks as $b)<option value="{{ $b->id }}" @selected($b->id==$deposit->bank_account_id)>Pay from {{ $b->name }}</option>@endforeach
                </select>
                <input type="number" step="0.01" min="0.01" max="{{ $deposit->balance }}" name="amount" value="{{ $deposit->balance }}" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                <button class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-50">Refund</button>
            </form>
        </div>
    </div>
    @endif
    @endpermission

    <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
        <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between">
            <p class="font-semibold text-gray-800">History</p>
            @if($deposit->journalEntry)<a href="{{ route('admin.accounting.journal-entries.show', $deposit->journalEntry) }}" class="text-xs text-blue-600 hover:underline">Receipt JE {{ $deposit->journalEntry->entry_number }} →</a>@endif
        </div>
        @if($deposit->applications->isEmpty())
            <p class="px-4 py-6 text-sm text-gray-400">Not used yet.</p>
        @else
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-100"><tr>
                <th class="text-left px-4 py-2 text-xs font-medium text-gray-500">Date</th>
                <th class="text-left px-4 py-2 text-xs font-medium text-gray-500">Type</th>
                <th class="text-left px-4 py-2 text-xs font-medium text-gray-500">Detail</th>
                <th class="text-right px-4 py-2 text-xs font-medium text-gray-500">Amount</th>
                <th class="text-left px-4 py-2 text-xs font-medium text-gray-500">JE</th>
            </tr></thead>
            <tbody class="divide-y divide-gray-50">
                @foreach($deposit->applications as $a)
                <tr>
                    <td class="px-4 py-2 text-gray-600">{{ $a->applied_date->format('d M Y') }}</td>
                    <td class="px-4 py-2">{{ $a->type === 'invoice' ? 'Applied to invoice' : 'Refund' }}</td>
                    <td class="px-4 py-2 text-gray-600">{{ $a->type === 'invoice' ? $a->invoice?->invoice_number : 'from '.$a->bankAccount?->name }}</td>
                    <td class="px-4 py-2 text-right font-mono">Tsh {{ number_format($a->amount, 0) }}</td>
                    <td class="px-4 py-2">@if($a->journalEntry)<a href="{{ route('admin.accounting.journal-entries.show', $a->journalEntry) }}" class="text-xs text-blue-600 hover:underline">{{ $a->journalEntry->entry_number }}</a>@endif</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif
    </div>

    <script>
        (function () {
            const sel = document.getElementById('applyInvoice'), amt = document.getElementById('applyAmount');
            if (sel && amt) {
                const fill = () => { amt.value = sel.selectedOptions[0].dataset.out; };
                sel.addEventListener('change', fill); fill();
            }
        })();
    </script>
</x-admin-layout>
