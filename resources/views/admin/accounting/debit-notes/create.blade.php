<x-admin-layout>
    <div class="mb-6">
        <a href="{{ route('admin.accounting.debit-notes.index') }}" class="text-sm text-gray-500 hover:text-gray-700">← Debit Notes</a>
        <h1 class="text-2xl font-bold text-gray-900 mt-2">New Debit Note</h1>
        <p class="text-sm text-gray-500 mt-0.5">When issued, the amount is added to the invoice total and to Accounts Receivable.</p>
    </div>

    <form method="POST" action="{{ route('admin.accounting.debit-notes.store') }}" class="max-w-2xl space-y-5">
        @csrf
        @if($errors->any())
        <div class="bg-red-50 border border-red-200 rounded-lg px-4 py-3"><ul class="text-sm text-red-700 list-disc list-inside">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
        @endif

        <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5 space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Invoice <span class="text-red-500">*</span></label>
                <select name="invoice_id" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    <option value="">Select invoice</option>
                    @foreach($invoices as $inv)
                    <option value="{{ $inv->id }}" @selected(old('invoice_id', $selected)==$inv->id)>{{ $inv->invoice_number }} — {{ $inv->client?->display_name }} (Tsh {{ number_format($inv->total_amount,0) }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Date <span class="text-red-500">*</span></label>
                <input type="date" name="issued_date" value="{{ old('issued_date', date('Y-m-d')) }}" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Reason <span class="text-red-500">*</span></label>
                <input type="text" name="reason" value="{{ old('reason') }}" required maxlength="500" placeholder="e.g. Extra running hours beyond contract" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Amount (excl. VAT) <span class="text-red-500">*</span></label>
                    <input type="number" step="0.01" min="0.01" name="amount" id="dnAmount" value="{{ old('amount') }}" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">VAT Amount</label>
                    <input type="number" step="0.01" min="0" name="vat_amount" id="dnVat" value="{{ old('vat_amount', 0) }}" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    <button type="button" id="dnCalcVat" class="text-xs text-blue-600 mt-1 hover:underline">Calculate 18%</button>
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                <textarea name="notes" rows="2" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">{{ old('notes') }}</textarea>
            </div>
        </div>
        <div class="flex gap-3">
            <button class="px-5 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700">Save as Draft</button>
            <a href="{{ route('admin.accounting.debit-notes.index') }}" class="px-5 py-2 border border-gray-300 rounded-lg text-sm text-gray-700">Cancel</a>
        </div>
    </form>
    <script>
        document.getElementById('dnCalcVat').addEventListener('click', function () {
            const a = parseFloat(document.getElementById('dnAmount').value) || 0;
            document.getElementById('dnVat').value = (a * 0.18).toFixed(2);
        });
    </script>
</x-admin-layout>
