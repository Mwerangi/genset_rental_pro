<x-admin-layout>
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Customer Deposits</h1>
            <p class="text-sm text-gray-500 mt-0.5">Advance payments held as a liability until applied to an invoice or refunded</p>
        </div>
        @permission('manage_accounts')
        <a href="{{ route('admin.accounting.customer-deposits.create') }}" class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700">+ Record Deposit</a>
        @endpermission
    </div>

    @if(session('success'))<div class="mb-4 bg-green-50 border border-green-200 rounded-lg px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>@endif

    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-4 mb-5 inline-block min-w-[260px]">
        <p class="text-xs text-gray-500">Total deposits currently held (GL 2150)</p>
        <p class="text-2xl font-bold text-gray-900 mt-1">Tsh {{ number_format($held, 0) }}</p>
    </div>

    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-4 mb-4">
        <form method="GET" class="flex gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search deposit #, reference, client…" class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm">
            <select name="status" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
                <option value="">All Statuses</option>
                @foreach(['open','closed','voided'] as $s)<option value="{{ $s }}" @selected(request('status')===$s)>{{ ucfirst($s) }}</option>@endforeach
            </select>
            <button class="px-4 py-2 bg-gray-100 border border-gray-200 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-200">Filter</button>
        </form>
    </div>

    <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
        @if($deposits->isEmpty())
            <div class="text-center py-12 text-gray-400">No deposits recorded</div>
        @else
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr>
                    @foreach(['Deposit #','Received','Client','Reference'] as $h)<th class="text-left px-4 py-3 text-xs font-medium text-gray-500 uppercase">{{ $h }}</th>@endforeach
                    <th class="text-right px-4 py-3 text-xs font-medium text-gray-500 uppercase">Amount</th>
                    <th class="text-right px-4 py-3 text-xs font-medium text-gray-500 uppercase">Balance</th>
                    <th class="text-left px-4 py-3 text-xs font-medium text-gray-500 uppercase">Status</th><th></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @foreach($deposits as $d)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 font-medium text-gray-900">{{ $d->deposit_number }}</td>
                    <td class="px-4 py-3 text-gray-600">{{ $d->received_date->format('d M Y') }}</td>
                    <td class="px-4 py-3 text-gray-700">{{ $d->client?->display_name }}</td>
                    <td class="px-4 py-3 text-xs text-gray-500">{{ $d->reference ?: '—' }}</td>
                    <td class="px-4 py-3 text-right font-mono">Tsh {{ number_format($d->amount, 0) }}</td>
                    <td class="px-4 py-3 text-right font-mono font-semibold">{{ $d->status === 'voided' ? '—' : 'Tsh '.number_format($d->balance, 0) }}</td>
                    <td class="px-4 py-3"><span class="inline-flex px-2 py-0.5 rounded text-xs font-medium {{ ['open'=>'bg-blue-50 text-blue-700','closed'=>'bg-green-50 text-green-700','voided'=>'bg-red-50 text-red-700'][$d->status] ?? '' }}">{{ ucfirst($d->status) }}</span></td>
                    <td class="px-4 py-3 text-right"><a href="{{ route('admin.accounting.customer-deposits.show', $d) }}" class="text-xs text-blue-600 hover:underline">View</a></td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <div class="px-4 py-3 border-t border-gray-100">{{ $deposits->links() }}</div>
        @endif
    </div>
</x-admin-layout>
