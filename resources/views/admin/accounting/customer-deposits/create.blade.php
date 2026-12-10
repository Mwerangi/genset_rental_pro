<x-admin-layout>
    <div class="mb-6">
        <a href="{{ route('admin.accounting.customer-deposits.index') }}" class="text-sm text-gray-500 hover:text-gray-700">← Customer Deposits</a>
        <h1 class="text-2xl font-bold text-gray-900 mt-2">Record Customer Deposit</h1>
        <p class="text-sm text-gray-500 mt-0.5">Posts: Dr Bank / Cr Customer Deposits (liability). It is not revenue until used against an invoice.</p>
    </div>

    <form method="POST" action="{{ route('admin.accounting.customer-deposits.store') }}" class="max-w-2xl space-y-5">
        @csrf
        @if($errors->any())
        <div class="bg-red-50 border border-red-200 rounded-lg px-4 py-3"><ul class="text-sm text-red-700 list-disc list-inside">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
        @endif
        @if(session('error'))<div class="bg-red-50 border border-red-200 rounded-lg px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>@endif

        <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5 space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Client <span class="text-red-500">*</span></label>
                <select name="client_id" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    <option value="">Select client</option>
                    @foreach($clients as $c)<option value="{{ $c->id }}" @selected(old('client_id')==$c->id)>{{ $c->company_name ?: $c->full_name }}</option>@endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Amount (TZS) <span class="text-red-500">*</span></label>
                    <input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount') }}" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Date Received <span class="text-red-500">*</span></label>
                    <input type="date" name="received_date" value="{{ old('received_date', date('Y-m-d')) }}" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Received Into <span class="text-red-500">*</span></label>
                    <select name="bank_account_id" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                        <option value="">Select account</option>
                        @foreach($banks as $b)<option value="{{ $b->id }}" @selected(old('bank_account_id')==$b->id)>{{ $b->name }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Payment Method</label>
                    <select name="payment_method" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                        @foreach(['bank_transfer'=>'Bank Transfer','cash'=>'Cash','cheque'=>'Cheque','mobile_money'=>'Mobile Money'] as $k=>$v)<option value="{{ $k }}" @selected(old('payment_method')===$k)>{{ $v }}</option>@endforeach
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Reference</label>
                <input type="text" name="reference" value="{{ old('reference') }}" placeholder="Bank reference / receipt no." class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                <textarea name="notes" rows="2" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">{{ old('notes') }}</textarea>
            </div>
        </div>
        <div class="flex gap-3">
            <button class="px-5 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700">Record Deposit</button>
            <a href="{{ route('admin.accounting.customer-deposits.index') }}" class="px-5 py-2 border border-gray-300 rounded-lg text-sm text-gray-700">Cancel</a>
        </div>
    </form>
</x-admin-layout>
