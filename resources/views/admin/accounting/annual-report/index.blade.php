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
        <div class="ml-auto flex gap-2 items-center">
            <label class="text-xs text-gray-600 flex items-center gap-1.5 mr-2" title="Adds every journal entry behind the account figures">
                <input type="checkbox" id="with-detail" checked> Include ledger entries
            </label>
            <a href="{{ route('admin.accounting.reports.annual.pdf', ['from' => $from, 'to' => $to]) }}" data-no-loader data-export class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-50">Export PDF</a>
            <a href="{{ route('admin.accounting.reports.annual.excel', ['from' => $from, 'to' => $to]) }}" data-no-loader data-export class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-50">Export Excel</a>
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
        <p class="text-xs text-gray-400 mb-4">Click any underlined figure in the income statement or balance sheet to see the journal entries that make it up.</p>
        @include('admin.accounting.annual-report._statements', ['interactive' => true])
    </div>

    <div id="drill-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4" style="background:rgba(0,0,0,0.4);" onclick="if(event.target===this) this.classList.add('hidden')">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-5xl flex flex-col" style="max-height:88vh;" onclick="event.stopPropagation()">
            <div class="flex items-start justify-between px-6 py-4 border-b">
                <div>
                    <h3 class="font-bold text-gray-900 text-lg" id="drill-title"></h3>
                    <p class="text-xs text-gray-500 mt-0.5" id="drill-sub"></p>
                </div>
                <button type="button" onclick="document.getElementById('drill-modal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 text-2xl leading-none">&times;</button>
            </div>
            <div class="overflow-auto px-6 py-4" id="drill-body"></div>
        </div>
    </div>

    <script>
        (function () {
            var url = @json(route('admin.accounting.reports.annual.drill'));
            var fmt = function (n) { return n === null || n === undefined || n === '' ? '' : Number(n).toLocaleString('en', {minimumFractionDigits: 2, maximumFractionDigits: 2}); };
            var esc = function (t) { var d = document.createElement('div'); d.textContent = t == null ? '' : t; return d.innerHTML; };
            var body = document.getElementById('drill-body');

            document.addEventListener('click', function (e) {
                var a = e.target.closest('.fs-drill');
                if (!a) return;
                e.preventDefault();
                var d = JSON.parse(a.getAttribute('data-drill'));
                document.getElementById('drill-title').textContent = 'Loading…';
                document.getElementById('drill-sub').textContent = '';
                body.innerHTML = '';
                document.getElementById('drill-modal').classList.remove('hidden');
                fetch(url + '?' + new URLSearchParams({scope: d.s, from: d.f, to: d.t, mode: d.m}), {headers: {'Accept': 'application/json'}})
                    .then(function (r) { if (!r.ok) throw new Error('Could not load entries'); return r.json(); })
                    .then(function (j) {
                        document.getElementById('drill-title').textContent = j.title;
                        document.getElementById('drill-sub').textContent = j.subtitle;
                        var h = '<table class="fs-table"><thead><tr><th style="text-align:left">Date</th><th style="text-align:left">Entry #</th>' + (j.single ? '' : '<th style="text-align:left">Account</th>') +
                            '<th style="text-align:left">Description</th><th style="text-align:left">Source</th><th style="text-align:right">Debit</th><th style="text-align:right">Credit</th>' + (j.single ? '<th style="text-align:right">Balance</th>' : '') + '</tr></thead><tbody>';
                        if (j.opening !== null) h += '<tr class="fs-subtotal"><td colspan="' + (j.single ? 7 : 8) + '">Balance brought forward</td><td style="text-align:right">' + fmt(j.opening) + '</td></tr>';
                        j.rows.forEach(function (r) {
                            h += '<tr><td style="white-space:nowrap">' + esc(r.date) + '</td><td><a href="' + esc(r.url) + '" target="_blank" class="fs-drill">' + esc(r.entry) + '</a></td>' +
                                (j.single ? '' : '<td>' + esc(r.account) + '</td>') + '<td>' + esc(r.description) + '</td><td style="color:#6b7280">' + esc(r.source) + '</td>' +
                                '<td style="text-align:right">' + (r.debit ? fmt(r.debit) : '') + '</td><td style="text-align:right">' + (r.credit ? fmt(r.credit) : '') + '</td>' +
                                (j.single ? '<td style="text-align:right">' + fmt(r.balance) + '</td>' : '') + '</tr>';
                        });
                        if (!j.rows.length) h += '<tr><td colspan="8" style="text-align:center;color:#9ca3af;padding:18px;">No entries in this period.</td></tr>';
                        h += '<tr class="fs-total"><td colspan="' + (j.single ? 4 : 5) + '">Total / ' + (j.single ? 'closing balance' : 'net figure') + '</td><td style="text-align:right">' + fmt(j.debit) + '</td><td style="text-align:right">' + fmt(j.credit) + '</td><td style="text-align:right">' + fmt(j.closing) + '</td></tr></tbody></table>';
                        body.innerHTML = h;
                    })
                    .catch(function (err) { document.getElementById('drill-title').textContent = err.message; });
            });

            document.querySelectorAll('[data-export]').forEach(function (a) {
                a.addEventListener('click', function () {
                    var u = new URL(a.href, location.origin);
                    u.searchParams.set('detail', document.getElementById('with-detail').checked ? '1' : '0');
                    a.href = u.toString();
                });
            });
        })();

        document.getElementById('fy-pick')?.addEventListener('change', function () {
            if (!this.value) return;
            const [f, t] = this.value.split('|');
            document.getElementById('from').value = f;
            document.getElementById('to').value = t;
            document.getElementById('range-form').submit();
        });
    </script>
</x-admin-layout>
