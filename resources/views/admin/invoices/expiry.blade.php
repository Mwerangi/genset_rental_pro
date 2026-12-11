<x-admin-layout>
    @php
        $tabs = [
            'pending'  => ['Pending Expiry', $pending, 'Unpaid and past the due date. Confirm to expire, or extend if the client has promised to pay.'],
            'due_soon' => ['Due Soon', $dueSoon, 'Falling due within ' . \App\Models\Invoice::DUE_SOON_DAYS . ' days.'],
            'partial'  => ['Part-Paid Overdue', $partial, 'Overdue but already partly paid. These cannot expire; extend the date or follow up the balance.'],
            'expired'  => ['Expired', $expired, 'Removed from receivables and sales. Reinstate if the client pays later.'],
        ];
        $rows = $tabs[$tab][1];
        $canExtend = auth()->user() && \App\Services\PermissionService::can(auth()->user(), 'edit_invoices');
        $canExpire = auth()->user() && \App\Services\PermissionService::can(auth()->user(), 'void_invoices');
    @endphp

    <div class="mb-6 flex items-center justify-between">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <a href="{{ route('admin.invoices.index') }}" class="text-sm text-gray-500 hover:text-gray-700">Invoices</a>
                <span class="text-gray-400">/</span>
                <span class="text-sm font-semibold text-gray-700">Expiry List</span>
            </div>
            <h1 class="text-2xl font-bold text-gray-900">Invoice Expiry List</h1>
            <p class="text-gray-500 mt-1">Invoices unpaid at their due date wait here until someone confirms the expiry or extends the date.</p>
        </div>
    </div>

    @if(session('success'))<div class="mb-4 bg-green-50 border border-green-200 rounded-lg px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="mb-4 bg-red-50 border border-red-200 rounded-lg px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>@endif

    <div class="flex flex-wrap gap-2 mb-4">
        @foreach($tabs as $key => [$label, $list])
            <a href="{{ route('admin.invoices.expiry', ['tab' => $key]) }}" class="px-4 py-2 rounded-lg text-sm font-semibold border {{ $tab === $key ? 'text-white border-transparent' : 'text-gray-600 border-gray-300 hover:bg-gray-50' }}" @if($tab === $key) style="background:#ea580c;" @endif>
                {{ $label }} <span class="ml-1 text-xs opacity-80">{{ $list->count() }}</span>
            </a>
        @endforeach
    </div>
    <p class="text-xs text-gray-500 mb-3">{{ $tabs[$tab][2] }}</p>

    <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-x-auto">
        <table class="w-full text-sm">
            <thead style="background:#f9fafb;">
                <tr class="text-left text-xs font-semibold text-gray-500 uppercase tracking-wide">
                    <th class="px-4 py-3">Invoice</th>
                    <th class="px-4 py-3">Client</th>
                    <th class="px-4 py-3">Due</th>
                    <th class="px-4 py-3 text-right">Balance</th>
                    <th class="px-4 py-3">{{ $tab === 'expired' ? 'Expired' : 'Days' }}</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($rows as $inv)
                    @php $days = (int) now()->startOfDay()->diffInDays($inv->due_date->startOfDay(), false); @endphp
                    <tr>
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.invoices.show', $inv) }}" class="font-semibold text-red-600 hover:underline">{{ $inv->invoice_number }}</a>
                            @if($inv->dueExtensions->count() ?? 0)<span class="ml-1 text-[10px] text-orange-600">extended</span>@endif
                        </td>
                        <td class="px-4 py-3 text-gray-700">{{ $inv->client?->company_name ?? $inv->client?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-gray-600">{{ $inv->due_date->format('d M Y') }}</td>
                        <td class="px-4 py-3 text-right font-mono">{{ $inv->currency }} {{ number_format($inv->balance_due, 2) }}</td>
                        <td class="px-4 py-3 text-xs">
                            @if($tab === 'expired')
                                {{ $inv->expired_at?->format('d M Y') }} <span class="text-gray-400">· {{ $inv->expiry_reason }}</span>
                            @elseif($days < 0)
                                <span class="font-semibold text-red-600">{{ abs($days) }} day(s) overdue</span>
                            @else
                                <span class="font-semibold text-amber-600">{{ $days === 0 ? 'due today' : "in {$days} day(s)" }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            @if($tab === 'expired')
                                @if($canExtend)<button type="button" onclick="openExpiry('reinstate', {{ $inv->id }}, '{{ $inv->invoice_number }}')" class="px-3 py-1.5 text-xs font-semibold rounded-lg text-white" style="background:#ea580c;">Reinstate</button>@endif
                            @else
                                @if($canExtend)<button type="button" onclick="openExpiry('extend', {{ $inv->id }}, '{{ $inv->invoice_number }}')" class="px-3 py-1.5 text-xs font-semibold rounded-lg border border-orange-300 text-orange-700 hover:bg-orange-50">Extend</button>@endif
                                @if($tab === 'pending' && $canExpire)<button type="button" onclick="openExpiry('confirm', {{ $inv->id }}, '{{ $inv->invoice_number }}')" class="ml-1 px-3 py-1.5 text-xs font-semibold rounded-lg text-white" style="background:#991b1b;">Confirm Expiry</button>@endif
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-gray-400">Nothing here.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div id="expiry-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4" style="background:rgba(0,0,0,0.4);" onclick="if(event.target===this) this.classList.add('hidden')">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md" onclick="event.stopPropagation()">
            <div class="px-6 py-5 border-b"><h3 class="font-bold text-gray-900 text-lg" id="expiry-title"></h3></div>
            <form method="POST" id="expiry-form" class="p-6 space-y-4">
                @csrf
                <p class="text-sm text-gray-500" id="expiry-help"></p>
                <div id="expiry-date-wrap">
                    <label class="block text-sm font-medium text-gray-700 mb-1">New due date <span style="color:#dc2626;">*</span></label>
                    <input type="date" name="new_due_date" id="expiry-date" min="{{ now()->toDateString() }}" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-red-500">
                    <div class="flex gap-2 mt-2">
                        @foreach([7, 14, 30] as $d)
                            <button type="button" onclick="document.getElementById('expiry-date').value = new Date(Date.now() + {{ $d }}*864e5).toISOString().slice(0,10)" class="px-2.5 py-1 text-xs border border-gray-300 rounded-md text-gray-600 hover:bg-gray-50">+{{ $d }} days</button>
                        @endforeach
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1" id="expiry-reason-label">Reason</label>
                    <input type="text" name="reason" id="expiry-reason" maxlength="255" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-red-500">
                </div>
                <div class="flex justify-end gap-3 pt-2">
                    <button type="button" onclick="document.getElementById('expiry-modal').classList.add('hidden')" class="px-4 py-2 text-sm border border-gray-300 rounded-lg text-gray-600 hover:bg-gray-50">Cancel</button>
                    <button type="submit" id="expiry-submit" class="px-5 py-2 rounded-lg text-sm font-semibold text-white" style="background:#ea580c;"></button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openExpiry(mode, id, number) {
            var base = "{{ url('admin/invoices') }}/" + id;
            var cfg = {
                extend:    {url: base + '/extend-due',     title: 'Extend ' + number,    help: 'Give the client more time. The reason is kept in the invoice history.', btn: 'Save New Due Date', date: true,  rname: 'reason', rlabel: 'Reason / client promise'},
                reinstate: {url: base + '/reinstate',      title: 'Reinstate ' + number, help: 'Puts the invoice back into receivables and sales.',                         btn: 'Reinstate Invoice', date: true,  rname: 'reason', rlabel: 'Reason'},
                confirm:   {url: base + '/confirm-expiry', title: 'Expire ' + number,    help: 'Reverses the invoice from receivables and sales. It can be reinstated later.', btn: 'Confirm Expiry',    date: false, rname: 'expiry_reason', rlabel: 'Reason (optional)'}
            }[mode];
            document.getElementById('expiry-form').action = cfg.url;
            document.getElementById('expiry-title').textContent = cfg.title;
            document.getElementById('expiry-help').textContent = cfg.help;
            document.getElementById('expiry-submit').textContent = cfg.btn;
            document.getElementById('expiry-reason').name = cfg.rname;
            document.getElementById('expiry-reason-label').textContent = cfg.rlabel;
            var d = document.getElementById('expiry-date');
            document.getElementById('expiry-date-wrap').style.display = cfg.date ? '' : 'none';
            d.required = cfg.date; d.disabled = !cfg.date;
            if (cfg.date) d.value = new Date(Date.now() + 7*864e5).toISOString().slice(0,10);
            document.getElementById('expiry-modal').classList.remove('hidden');
        }
    </script>
</x-admin-layout>
