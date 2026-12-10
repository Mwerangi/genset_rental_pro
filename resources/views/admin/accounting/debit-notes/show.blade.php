<x-admin-layout>
    @php
        $statusStyle = match($debitNote->status) {
            'draft'=>'bg-gray-100 text-gray-600', 'issued'=>'bg-blue-50 text-blue-700', 'voided'=>'bg-red-50 text-red-700', default=>''
        };
    @endphp

    <div class="mb-6 flex items-center justify-between">
        <div>
            <a href="{{ route('admin.accounting.debit-notes.index') }}" class="text-sm text-gray-500 hover:text-gray-700">← Debit Notes</a>
            <h1 class="text-2xl font-bold text-gray-900 mt-2">{{ $debitNote->dn_number }}</h1>
            <div class="flex items-center gap-3 mt-1">
                <span class="inline-flex px-2 py-0.5 rounded text-xs font-medium {{ $statusStyle }}">{{ ucfirst($debitNote->status) }}</span>
                <span class="text-sm text-gray-500">{{ $debitNote->client?->display_name }}</span>
            </div>
        </div>
        <div class="flex gap-2">
            @if($debitNote->status === 'draft')
            @permission('issue_credit_notes')
            <form method="POST" action="{{ route('admin.accounting.debit-notes.issue', $debitNote) }}" data-confirm-title="Issue debit note?" data-confirm-text="A journal entry will be posted and the amount added to the invoice total." data-confirm-button="Issue" data-confirm-color="#2563eb">
                @csrf
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700">
                    Issue Debit Note
                </button>
            </form>
            @endpermission
            @elseif(in_array($debitNote->status, ['issued']))
            @permission('void_credit_notes')
            <form method="POST" action="{{ route('admin.accounting.debit-notes.void', $debitNote) }}" data-confirm-title="Void debit note?" data-confirm-text="The journal entry will be reversed and the invoice total reduced." data-confirm-button="Void" data-confirm-color="#dc2626">
                @csrf
                <button type="submit" class="px-4 py-2 border border-red-200 text-red-600 rounded-lg text-sm font-medium hover:bg-red-50">
                    Void
                </button>
            </form>
            @endpermission
            @endif
        </div>
    </div>

    @if(session('success'))<div class="mb-4 bg-green-50 border border-green-200 rounded-lg px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="mb-4 bg-red-50 border border-red-200 rounded-lg px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>@endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="lg:col-span-2 space-y-5">
            <!-- Details -->
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5">
                <p class="text-sm font-semibold text-gray-700 mb-3">Debit Note Details</p>
                <dl class="grid grid-cols-2 gap-x-6 gap-y-2 text-sm">
                    <dt class="text-gray-500">Issue Date</dt><dd class="font-medium text-gray-900">{{ $debitNote->issued_date->format('d M Y') }}</dd>
                    <dt class="text-gray-500">Client</dt><dd class="text-gray-900">{{ $debitNote->client?->display_name }}</dd>
                    @if($debitNote->invoice)
                    <dt class="text-gray-500">Invoice</dt>
                    <dd><span class="font-mono text-sm text-blue-600">{{ $debitNote->invoice->invoice_number }}</span></dd>
                    @endif
                    <dt class="text-gray-500">Reason</dt><dd class="text-gray-900">{{ $debitNote->reason }}</dd>
                </dl>
            </div>

            <!-- Journal Entry Lines -->
            @if($debitNote->journalEntry)
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
                <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between">
                    <p class="font-semibold text-gray-800">Journal Entry</p>
                    <a href="{{ route('admin.accounting.journal-entries.show', $debitNote->journalEntry) }}" class="text-xs text-blue-600 hover:underline">{{ $debitNote->journalEntry->entry_number }} →</a>
                </div>
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 border-b border-gray-100">
                        <tr>
                            <th class="text-left px-4 py-2 text-xs font-medium text-gray-500">Account</th>
                            <th class="text-right px-4 py-2 text-xs font-medium text-gray-500">Debit</th>
                            <th class="text-right px-4 py-2 text-xs font-medium text-gray-500">Credit</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @foreach($debitNote->journalEntry->lines as $line)
                        <tr>
                            <td class="px-4 py-2 text-gray-700">
                                <span class="font-mono text-xs text-gray-400 mr-2">{{ $line->account->code }}</span>{{ $line->account->name }}
                            </td>
                            <td class="px-4 py-2 text-right font-mono text-sm">{{ $line->debit > 0 ? number_format($line->debit,2) : '' }}</td>
                            <td class="px-4 py-2 text-right font-mono text-sm">{{ $line->credit > 0 ? number_format($line->credit,2) : '' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50 border-t border-gray-200">
                        <tr>
                            <td class="px-4 py-2 text-xs font-medium text-gray-500">Totals</td>
                            <td class="px-4 py-2 text-right font-bold font-mono text-sm">{{ number_format($debitNote->journalEntry->lines->sum('debit'),2) }}</td>
                            <td class="px-4 py-2 text-right font-bold font-mono text-sm">{{ number_format($debitNote->journalEntry->lines->sum('credit'),2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            @elseif($debitNote->status==='draft')
            <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-sm text-amber-700">
                No journal entry yet. Issue this debit note to post to the ledger.
            </div>
            @endif
        </div>

        <!-- Side summary -->
        <div class="space-y-4">
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5">
                <p class="text-xs text-gray-500 uppercase font-semibold tracking-wide mb-3">Amounts</p>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between"><span class="text-gray-500">Subtotal</span><span>Tsh {{ number_format($debitNote->amount,0) }}</span></div>
                    <div class="flex justify-between"><span class="text-gray-500">VAT</span><span>Tsh {{ number_format($debitNote->vat_amount,0) }}</span></div>
                    <div class="flex justify-between font-bold border-t pt-2"><span>Total Debit</span><span>Tsh {{ number_format($debitNote->total_amount,0) }}</span></div>
                </div>
            </div>
        </div>
    </div>

</x-admin-layout>
