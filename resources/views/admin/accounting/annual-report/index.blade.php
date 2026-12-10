<x-admin-layout>
    <style>@include('admin.accounting.annual-report._styles')</style>

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Annual Financial Statements</h1>
        <p class="text-sm text-gray-500 mt-0.5">Income statement, balance sheet, cash flow and equity for any period, all in one place</p>
    </div>

    @if($errors->any())<div class="mb-4 bg-red-50 border border-red-200 rounded-lg px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif

    <form method="GET" id="range-form" class="bg-white border border-gray-200 rounded-xl shadow-sm p-4 mb-5 flex flex-wrap gap-3 items-end">
        @if($fiscalYears->isNotEmpty())
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Fiscal year</label>
            <select id="fy-pick" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
                <option value="">Custom range</option>
                @foreach($fiscalYears as $fy)
                    <option value="{{ $fy->start_date->toDateString() }}|{{ $fy->end_date->toDateString() }}"
                        {{ $fy->start_date->toDateString() === $from && $fy->end_date->toDateString() === $to ? 'selected' : '' }}>
                        {{ $fy->name }} ({{ ucfirst($fy->status) }})
                    </option>
                @endforeach
            </select>
        </div>
        @endif
        <div><label class="block text-xs font-medium text-gray-600 mb-1">Start date</label><input type="date" name="from" id="from" value="{{ $from }}" class="border border-gray-300 rounded-lg px-3 py-2 text-sm"></div>
        <div><label class="block text-xs font-medium text-gray-600 mb-1">End date</label><input type="date" name="to" id="to" value="{{ $to }}" class="border border-gray-300 rounded-lg px-3 py-2 text-sm"></div>
        <button class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700">Generate</button>
        <div class="ml-auto flex gap-2">
            <a href="{{ route('admin.accounting.reports.annual.pdf', ['from' => $from, 'to' => $to]) }}" data-no-loader class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-50">Export PDF</a>
            <a href="{{ route('admin.accounting.reports.annual.excel', ['from' => $from, 'to' => $to]) }}" data-no-loader class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-50">Export Excel</a>
        </div>
    </form>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-5">
        @foreach($report['summary'] as $label => $val)
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-4">
                <p class="text-xs text-gray-500 uppercase tracking-wide">{{ $label }}</p>
                <p class="text-xl font-bold mt-1 {{ $val < 0 ? 'text-red-600' : 'text-gray-900' }}">Tsh {{ number_format($val, 2) }}</p>
            </div>
        @endforeach
    </div>

    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6">
        @include('admin.accounting.annual-report._statements')
    </div>

    <script>
        document.getElementById('fy-pick')?.addEventListener('change', function () {
            if (!this.value) return;
            const [f, t] = this.value.split('|');
            document.getElementById('from').value = f;
            document.getElementById('to').value = t;
            document.getElementById('range-form').submit();
        });
    </script>
</x-admin-layout>
