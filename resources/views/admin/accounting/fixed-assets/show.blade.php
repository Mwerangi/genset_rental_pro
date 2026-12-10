<x-admin-layout>
    <div class="mb-6">
        <a href="{{ route('admin.accounting.fixed-assets.index') }}" class="text-xs text-gray-500 hover:text-red-600">&larr; Fixed Assets</a>
        <h1 class="text-2xl font-bold text-gray-900 mt-1">{{ $asset->asset_number }} — {{ $asset->name }}</h1>
        <p class="text-gray-500 mt-1">{{ \App\Models\FixedAsset::CATEGORIES[$asset->category][0] ?? $asset->category }} · acquired {{ $asset->acquisition_date->format('d M Y') }} · depreciating from {{ $asset->depreciation_start_date->format('d M Y') }} · {{ ucfirst(str_replace('_', ' ', $asset->status)) }}</p>
    </div>
    @if(session('success'))<div class="mb-4 bg-green-50 border border-green-200 rounded-lg px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>@endif

    <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
        @foreach([['Cost', $asset->cost], ['Salvage', $asset->salvage_value], ['Monthly', $asset->monthly_depreciation], ['Accum. Dep.', $asset->accumulated_depreciation], ['Net Book Value', $asset->net_book_value]] as [$l, $v])
        <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm"><div class="text-xs text-gray-500">{{ $l }}</div><div class="text-lg font-bold">{{ number_format($v, 2) }}</div></div>
        @endforeach
    </div>

    <div class="grid md:grid-cols-2 gap-6">
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
            <h2 class="font-semibold px-4 py-3 border-b border-gray-200">Posted depreciation</h2>
            <table class="w-full text-sm">
                <tbody class="divide-y divide-gray-100">
                @forelse($asset->entries as $e)
                    <tr><td class="px-4 py-1.5">{{ $e->period_end->format('M Y') }}</td>
                        <td class="px-4 py-1.5 text-right">{{ number_format($e->amount, 2) }}</td>
                        <td class="px-4 py-1.5 text-right">@if($e->journalEntry)<a class="text-red-600 hover:underline" href="{{ route('admin.accounting.journal-entries.show', $e->journalEntry) }}">{{ $e->journalEntry->entry_number }}</a>@endif</td></tr>
                @empty
                    <tr><td class="px-4 py-4 text-gray-500 text-center">Nothing posted yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
            <h2 class="font-semibold px-4 py-3 border-b border-gray-200">Projected schedule</h2>
            <div class="max-h-96 overflow-y-auto">
            <table class="w-full text-sm">
                <thead class="text-xs text-gray-500 bg-gray-50"><tr><th class="text-left px-4 py-1">Month</th><th class="text-right px-4">Charge</th><th class="text-right px-4">Accumulated</th><th class="text-right px-4">NBV</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                @forelse($schedule as $r)
                    <tr><td class="px-4 py-1.5">{{ $r['period_end']->format('M Y') }}</td><td class="px-4 text-right">{{ number_format($r['amount'], 2) }}</td><td class="px-4 text-right">{{ number_format($r['accumulated'], 2) }}</td><td class="px-4 text-right">{{ number_format($r['nbv'], 2) }}</td></tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-4 text-gray-500 text-center">Fully depreciated.</td></tr>
                @endforelse
                </tbody>
            </table>
            </div>
        </div>
    </div>
</x-admin-layout>
