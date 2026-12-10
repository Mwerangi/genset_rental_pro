<x-admin-layout>
    <div class="mb-6">
        <a href="{{ route('admin.accounting.fiscal-periods.index') }}" class="text-xs text-gray-500 hover:text-red-600">&larr; Fiscal Periods</a>
        <h1 class="text-2xl font-bold text-gray-900 mt-1">Opening Balances</h1>
        <p class="text-gray-500 mt-1">Enter balance-sheet balances brought forward from another system. They are posted as one balanced journal entry dated at the start of your books. Total debits must equal total credits.</p>
    </div>

    @if(session('error'))<div class="mb-4 bg-red-50 border border-red-200 rounded-lg px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="mb-4 bg-red-50 border border-red-200 rounded-lg px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif

    @if($existing->isNotEmpty())
    <div class="mb-4 bg-amber-50 border border-amber-200 rounded-lg px-4 py-3 text-sm text-amber-800">
        Opening balances were already posted:
        @foreach($existing as $e)<a href="{{ route('admin.accounting.journal-entries.show', $e) }}" class="font-semibold underline">{{ $e->entry_number }}</a> ({{ $e->entry_date->format('d M Y') }}) @endforeach
        — posting again adds to them.
    </div>
    @endif

    <form method="POST" action="{{ route('admin.accounting.opening-balances.store') }}" x-data="{ dr: 0, cr: 0, recalc() { let d = 0, c = 0; this.$root.querySelectorAll('[data-dr]').forEach(i => d += parseFloat(i.value) || 0); this.$root.querySelectorAll('[data-cr]').forEach(i => c += parseFloat(i.value) || 0); this.dr = d; this.cr = c; } }">
        @csrf
        <div class="mb-4 flex items-end gap-3">
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">As at date</label>
                <input type="date" name="entry_date" value="{{ old('entry_date', now()->startOfYear()->toDateString()) }}" class="border border-gray-300 rounded-lg px-3 py-2 text-sm" required>
            </div>
        </div>

        <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden mb-4">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="text-left px-4 py-2 font-semibold text-gray-600">Account</th>
                        <th class="text-left px-4 py-2 font-semibold text-gray-600">Type</th>
                        <th class="text-right px-4 py-2 font-semibold text-gray-600 w-44">Debit</th>
                        <th class="text-right px-4 py-2 font-semibold text-gray-600 w-44">Credit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100" @input="recalc()">
                    @foreach($accounts as $a)
                    <tr>
                        <td class="px-4 py-1.5"><span class="font-mono text-gray-600">{{ $a->code }}</span> {{ $a->name }}</td>
                        <td class="px-4 py-1.5 text-xs text-gray-500">{{ ucfirst($a->type) }}</td>
                        <td class="px-4 py-1.5"><input data-dr type="number" step="0.01" min="0" name="lines[{{ $a->id }}][debit]" value="{{ old("lines.{$a->id}.debit") }}" class="w-full border border-gray-200 rounded px-2 py-1 text-right text-sm"></td>
                        <td class="px-4 py-1.5"><input data-cr type="number" step="0.01" min="0" name="lines[{{ $a->id }}][credit]" value="{{ old("lines.{$a->id}.credit") }}" class="w-full border border-gray-200 rounded px-2 py-1 text-right text-sm"></td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot class="border-t-2 border-gray-300 font-bold">
                    <tr>
                        <td class="px-4 py-2" colspan="2">Totals</td>
                        <td class="px-4 py-2 text-right" x-text="dr.toLocaleString('en', {minimumFractionDigits: 2})">0.00</td>
                        <td class="px-4 py-2 text-right" x-text="cr.toLocaleString('en', {minimumFractionDigits: 2})">0.00</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-1 text-xs font-normal" colspan="4" :class="Math.abs(dr - cr) < 0.005 ? 'text-green-600' : 'text-red-600'"
                            x-text="Math.abs(dr - cr) < 0.005 ? 'Balanced' : 'Out of balance by ' + Math.abs(dr - cr).toLocaleString('en', {minimumFractionDigits: 2})"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <button class="bg-red-600 text-white px-5 py-2 rounded-lg text-sm font-medium hover:bg-red-700">Post opening balances</button>
    </form>
</x-admin-layout>
