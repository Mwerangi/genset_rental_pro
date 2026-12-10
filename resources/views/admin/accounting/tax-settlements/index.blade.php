<x-admin-layout>
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">VAT & WHT Settlement</h1>
        <p class="text-gray-500 mt-1">Clear what you owe TRA. VAT: output VAT (2120) is offset by input VAT (1180) and the balance is paid. WHT: the amount held (2130) is remitted.</p>
    </div>
    @if(session('success'))<div class="mb-4 bg-green-50 border border-green-200 rounded-lg px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="mb-4 bg-red-50 border border-red-200 rounded-lg px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="mb-4 bg-red-50 border border-red-200 rounded-lg px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif

    <form method="GET" class="bg-white border border-gray-200 rounded-xl shadow-sm p-4 mb-5 flex gap-3 items-end">
        <div><label class="block text-xs font-medium text-gray-600 mb-1">Unsettled balances as at</label><input type="date" name="as_at" value="{{ $asAt }}" class="border border-gray-300 rounded-lg px-3 py-2 text-sm"></div>
        <button class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium">Refresh</button>
    </form>

    @php $n = fn ($v) => number_format($v, 2); @endphp
    <div class="grid md:grid-cols-2 gap-6 mb-6">
        @foreach([['vat', 'VAT return', $b['vat_due'] > 0 || $b['offset'] > 0], ['wht', 'WHT remittance', $b['wht'] > 0]] as [$tax, $title, $can])
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-4">
            <h2 class="font-semibold text-gray-900 mb-3">{{ $title }}</h2>
            <table class="w-full text-sm mb-3">
                @if($tax === 'vat')
                <tr><td class="py-1">Output VAT (2120)</td><td class="text-right">{{ $n($b['output']) }}</td></tr>
                <tr><td class="py-1">Less input VAT (1180)</td><td class="text-right">({{ $n($b['offset']) }})</td></tr>
                <tr class="border-t font-bold"><td class="py-1">VAT payable to TRA</td><td class="text-right">{{ $n($b['vat_due']) }}</td></tr>
                @if($b['vat_carry'] > 0)<tr><td class="py-1 text-xs text-gray-500">Input VAT carried forward</td><td class="text-right text-xs text-gray-500">{{ $n($b['vat_carry']) }}</td></tr>@endif
                @else
                <tr class="font-bold"><td class="py-1">WHT payable (2130)</td><td class="text-right">{{ $n($b['wht']) }}</td></tr>
                @endif
            </table>
            @permission('manage_accounts')
            @if($can)
            <form method="POST" action="{{ route('admin.accounting.tax-settlements.store') }}" class="grid grid-cols-2 gap-3">
                @csrf
                <input type="hidden" name="tax" value="{{ $tax }}"><input type="hidden" name="as_at" value="{{ $asAt }}">
                <div><label class="block text-xs font-semibold text-gray-600 mb-1">Payment date</label><input type="date" name="pay_date" value="{{ now()->toDateString() }}" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" required></div>
                <div><label class="block text-xs font-semibold text-gray-600 mb-1">Paid from</label>
                    <select name="account_id" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">@foreach($cashAccounts as $a)<option value="{{ $a->id }}">{{ $a->code }} {{ $a->name }}</option>@endforeach</select></div>
                <div class="col-span-2"><input name="reference" placeholder="TRA payment reference (optional)" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></div>
                <div class="col-span-2"><button class="bg-red-600 hover:bg-red-700 text-white text-sm font-semibold px-5 py-2 rounded-lg">Settle</button></div>
            </form>
            @else<p class="text-sm text-gray-500">Nothing to settle.</p>@endif
            @endpermission
        </div>
        @endforeach
    </div>

    <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
        <h2 class="font-semibold px-4 py-3 border-b border-gray-200">Settlement history</h2>
        <table class="w-full text-sm"><tbody class="divide-y divide-gray-100">
        @forelse($history as $h)
            <tr><td class="px-4 py-1.5">{{ $h->entry_date->format('d M Y') }}</td>
                <td class="px-4 py-1.5"><a class="text-red-600 hover:underline" href="{{ route('admin.accounting.journal-entries.show', $h) }}">{{ $h->entry_number }}</a> {{ $h->description }}</td>
                <td class="px-4 py-1.5 text-gray-500">{{ $h->reference }}</td>
                <td class="px-4 py-1.5 text-right">{{ $n($h->lines->sum('debit')) }}</td></tr>
        @empty<tr><td class="px-4 py-4 text-center text-gray-500">No settlements yet.</td></tr>@endforelse
        </tbody></table>
    </div>
</x-admin-layout>
