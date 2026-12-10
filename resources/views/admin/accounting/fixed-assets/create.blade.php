<x-admin-layout>
    <div class="mb-6">
        <a href="{{ route('admin.accounting.fixed-assets.index') }}" class="text-xs text-gray-500 hover:text-red-600">&larr; Fixed Assets</a>
        <h1 class="text-2xl font-bold text-gray-900 mt-1">Register Asset</h1>
        <p class="text-gray-500 mt-1">Registering an asset does not post its purchase; record that through a journal entry or expense. The register drives monthly depreciation only.</p>
    </div>
    @if($errors->any())<div class="mb-4 bg-red-50 border border-red-200 rounded-lg px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif

    <form method="POST" action="{{ route('admin.accounting.fixed-assets.store') }}" class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 grid md:grid-cols-2 gap-4 max-w-3xl">
        @csrf
        <div class="md:col-span-2"><label class="block text-xs font-semibold text-gray-600 mb-1">Name</label>
            <input name="name" value="{{ old('name') }}" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" required></div>
        <div><label class="block text-xs font-semibold text-gray-600 mb-1">Category</label>
            <select name="category" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                @foreach($categories as $k => [$label, $code])<option value="{{ $k }}" @selected(old('category') === $k)>{{ $label }} ({{ $code }})</option>@endforeach
            </select></div>
        <div><label class="block text-xs font-semibold text-gray-600 mb-1">Useful life (months)</label>
            <input type="number" name="useful_life_months" value="{{ old('useful_life_months', 60) }}" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" required></div>
        <div><label class="block text-xs font-semibold text-gray-600 mb-1">Acquisition date</label>
            <input type="date" name="acquisition_date" value="{{ old('acquisition_date', now()->toDateString()) }}" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" required></div>
        <div><label class="block text-xs font-semibold text-gray-600 mb-1">Depreciation start date</label>
            <input type="date" name="depreciation_start_date" value="{{ old('depreciation_start_date', now()->toDateString()) }}" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" required></div>
        <div><label class="block text-xs font-semibold text-gray-600 mb-1">Cost</label>
            <input type="number" step="0.01" name="cost" value="{{ old('cost') }}" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" required></div>
        <div><label class="block text-xs font-semibold text-gray-600 mb-1">Salvage value</label>
            <input type="number" step="0.01" name="salvage_value" value="{{ old('salvage_value', 0) }}" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></div>
        <div class="md:col-span-2"><label class="block text-xs font-semibold text-gray-600 mb-1">Notes</label>
            <textarea name="notes" rows="2" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">{{ old('notes') }}</textarea></div>
        <div class="md:col-span-2"><button class="bg-red-600 hover:bg-red-700 text-white text-sm font-semibold px-5 py-2 rounded-lg">Register Asset</button></div>
    </form>
</x-admin-layout>
