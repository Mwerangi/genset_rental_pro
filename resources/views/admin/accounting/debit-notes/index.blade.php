<x-admin-layout>
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Debit Notes</h1>
            <p class="text-sm text-gray-500 mt-0.5">Extra charges added to an invoice after it was issued (e.g. overtime, extra fuel, damages)</p>
        </div>
        @permission('create_credit_notes')
        <a href="{{ route('admin.accounting.debit-notes.create') }}" class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700">+ New Debit Note</a>
        @endpermission
    </div>

    @if(session('success'))<div class="mb-4 bg-green-50 border border-green-200 rounded-lg px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>@endif

    <div class="grid grid-cols-3 gap-4 mb-5">
        @foreach([['draft','Draft'],['issued','Issued'],['voided','Voided']] as [$s,$label])
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-4">
            <p class="text-xs text-gray-500">{{ $label }} ({{ $totals[$s] }})</p>
            <p class="text-xl font-bold text-gray-900 mt-1">{{ $totals[$s.'_amount'] > 0 ? 'Tsh '.number_format($totals[$s.'_amount'],0) : '—' }}</p>
        </div>
        @endforeach
    </div>

    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-4 mb-4">
        <form method="GET" class="flex gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search DN #, client, reason…" class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm">
            <select name="status" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
                <option value="">All Statuses</option>
                @foreach(['draft','issued','voided'] as $s)<option value="{{ $s }}" @selected(request('status')===$s)>{{ ucfirst($s) }}</option>@endforeach
            </select>
            <button class="px-4 py-2 bg-gray-100 border border-gray-200 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-200">Filter</button>
        </form>
    </div>

    <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
        @if($debitNotes->isEmpty())
            <div class="text-center py-12 text-gray-400">No debit notes yet</div>
        @else
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr>
                    @foreach(['DN #','Date','Client','Invoice','Reason'] as $h)<th class="text-left px-4 py-3 text-xs font-medium text-gray-500 uppercase">{{ $h }}</th>@endforeach
                    <th class="text-right px-4 py-3 text-xs font-medium text-gray-500 uppercase">Total</th>
                    <th class="text-left px-4 py-3 text-xs font-medium text-gray-500 uppercase">Status</th><th></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @foreach($debitNotes as $dn)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 font-medium text-gray-900">{{ $dn->dn_number }}</td>
                    <td class="px-4 py-3 text-gray-600">{{ $dn->issued_date->format('d M Y') }}</td>
                    <td class="px-4 py-3 text-gray-700">{{ $dn->client?->display_name }}</td>
                    <td class="px-4 py-3 font-mono text-xs text-blue-600">{{ $dn->invoice?->invoice_number }}</td>
                    <td class="px-4 py-3 text-xs text-gray-500 max-w-xs truncate">{{ $dn->reason }}</td>
                    <td class="px-4 py-3 text-right font-semibold font-mono">Tsh {{ number_format($dn->total_amount, 0) }}</td>
                    <td class="px-4 py-3"><span class="inline-flex px-2 py-0.5 rounded text-xs font-medium {{ ['draft'=>'bg-gray-100 text-gray-600','issued'=>'bg-blue-50 text-blue-700','voided'=>'bg-red-50 text-red-700'][$dn->status] ?? '' }}">{{ ucfirst($dn->status) }}</span></td>
                    <td class="px-4 py-3 text-right"><a href="{{ route('admin.accounting.debit-notes.show', $dn) }}" class="text-xs text-blue-600 hover:underline">View</a></td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <div class="px-4 py-3 border-t border-gray-100">{{ $debitNotes->links() }}</div>
        @endif
    </div>
</x-admin-layout>
