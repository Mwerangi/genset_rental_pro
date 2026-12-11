<x-admin-layout>
    <style>@include('admin.accounting.listing-reports._styles')</style>

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">{{ $data['title'] }}</h1>
        <p class="text-sm text-gray-500 mt-0.5">{{ $data['subtitle'] }}</p>
    </div>

    @if($errors->any())<div class="mb-4 bg-red-50 border border-red-200 rounded-lg px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif

    @php $q = array_filter(array_merge(['from' => $from, 'to' => $to], $filters), fn ($v) => $v !== null && $v !== ''); @endphp
    <form method="GET" id="range-form" class="bg-white border border-gray-200 rounded-xl shadow-sm p-4 mb-5 flex flex-wrap gap-3 items-end">
        @if($fiscalYears->isNotEmpty())
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Fiscal year</label>
            <select id="fy-pick" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
                <option value="">Custom range</option>
                @foreach($fiscalYears as $fy)
                    <option value="{{ $fy->start_date->toDateString() }}|{{ $fy->end_date->toDateString() }}"
                        {{ $fy->start_date->toDateString() === $from && $fy->end_date->toDateString() === $to ? 'selected' : '' }}>{{ $fy->name }}</option>
                @endforeach
            </select>
        </div>
        @endif
        <div><label class="block text-xs font-medium text-gray-600 mb-1">Start date</label><input type="date" name="from" id="from" value="{{ $from }}" class="border border-gray-300 rounded-lg px-3 py-2 text-sm"></div>
        <div><label class="block text-xs font-medium text-gray-600 mb-1">End date</label><input type="date" name="to" id="to" value="{{ $to }}" class="border border-gray-300 rounded-lg px-3 py-2 text-sm"></div>

        @if($report === 'expenses')
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Ledger account</label>
                <select name="account_id" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    <option value="">All accounts</option>
                    @foreach($ledgerAccounts as $la)<option value="{{ $la->id }}" {{ ($filters['account_id'] ?? '') == $la->id ? 'selected' : '' }}>{{ $la->code }} {{ $la->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Status</label>
                <select name="status" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    <option value="approved_posted" {{ ($filters['status'] ?? 'approved_posted') === 'approved_posted' ? 'selected' : '' }}>Approved &amp; posted</option>
                    <option value="all" {{ ($filters['status'] ?? '') === 'all' ? 'selected' : '' }}>All statuses</option>
                </select>
            </div>
        @endif
        @if($report === 'bank-statement')
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Bank account</label>
                <select name="bank_account_id" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    <option value="">All accounts</option>
                    @foreach($bankAccounts as $ba)<option value="{{ $ba->id }}" {{ ($filters['bank_account_id'] ?? '') == $ba->id ? 'selected' : '' }}>{{ $ba->name }} ({{ $ba->currency ?: 'TZS' }})</option>@endforeach
                </select>
            </div>
        @endif

        <button class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700">Generate</button>
        <div class="ml-auto flex gap-2">
            <a href="{{ route('admin.accounting.reports.listing.pdf', ['report' => $report] + $q) }}" data-no-loader class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-50">Export PDF</a>
            <a href="{{ route('admin.accounting.reports.listing.excel', ['report' => $report] + $q) }}" data-no-loader class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-50">Export Excel</a>
        </div>
    </form>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
        @foreach($data['kpis'] as $label => $val)
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-4">
                <p class="text-xs text-gray-500 uppercase tracking-wide">{{ $label }}</p>
                <p class="text-lg font-bold mt-1 text-gray-900">{{ $val }}</p>
            </div>
        @endforeach
    </div>

    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5 overflow-x-auto">
        @include('admin.accounting.listing-reports._tables')
    </div>

    <script>
        (function () {
            var pick = document.getElementById('fy-pick');
            if (!pick) return;
            pick.addEventListener('change', function () {
                if (!pick.value) return;
                var p = pick.value.split('|');
                document.getElementById('from').value = p[0];
                document.getElementById('to').value = p[1];
                document.getElementById('range-form').submit();
            });
        })();
    </script>
</x-admin-layout>
