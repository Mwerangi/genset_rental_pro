<x-admin-layout>
    <div x-data="transferModal()" class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Bank & Cash Accounts</h1>
            <p class="text-gray-500 mt-1">Registered payment accounts and balances</p>
        </div>
        <div class="flex items-center gap-3">
            <button @click="transferOpen = true" class="inline-flex items-center gap-2 bg-white border border-gray-300 text-gray-700 px-4 py-2 rounded-lg text-sm font-medium hover:bg-gray-50">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                Transfer Funds
            </button>
            <button @click="topUpOpen = true" class="inline-flex items-center gap-2 bg-green-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-green-700">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Top Up Account
            </button>
            <a href="{{ route('admin.accounting.bank-accounts.create') }}"
               class="inline-flex items-center gap-2 bg-red-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-red-700">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                New Account
            </a>
        </div>

        {{-- Transfer Modal --}}
        <div x-show="transferOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/40" @click="transferOpen = false"></div>
            <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-md p-6" @click.stop>
                <div class="flex items-center justify-between mb-5">
                    <h2 class="text-lg font-bold text-gray-900">Transfer Funds</h2>
                    <button @click="transferOpen = false" class="text-gray-400 hover:text-gray-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('admin.accounting.account-transfers.store') }}">
                    @csrf
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">From Account <span class="text-red-500">*</span></label>
                            <select name="from_bank_account_id" x-model="fromId" @change="onAccountChange()" required
                                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-red-500 focus:border-red-500">
                                <option value="">— Select source account —</option>
                                @foreach($accounts as $ba)
                                <option value="{{ $ba->id }}" data-currency="{{ $ba->currency }}">{{ $ba->name }} ({{ $ba->currency }} {{ number_format($ba->current_balance, 0) }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">To Account <span class="text-red-500">*</span></label>
                            <select name="to_bank_account_id" x-model="toId" @change="onAccountChange()" required
                                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-red-500 focus:border-red-500">
                                <option value="">— Select destination account —</option>
                                @foreach($accounts as $ba)
                                <option value="{{ $ba->id }}" data-currency="{{ $ba->currency }}">{{ $ba->name }} ({{ $ba->currency }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    <span x-text="fromCurrency ? 'Amount (' + fromCurrency + ')' : 'Amount'"></span>
                                    <span class="text-red-500">*</span>
                                </label>
                                <input type="number" name="amount" x-model="amount" @input="calcToAmount()" min="0.01" step="0.01" required
                                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-red-500 focus:border-red-500"
                                    placeholder="0.00">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Date <span class="text-red-500">*</span></label>
                                <input type="date" name="transfer_date" required value="{{ date('Y-m-d') }}"
                                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-red-500 focus:border-red-500">
                            </div>
                        </div>

                        {{-- FX section — shown only when currencies differ --}}
                        <div x-show="isFx" x-transition class="bg-blue-50 border border-blue-200 rounded-xl p-4 space-y-3">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-xs font-semibold text-blue-700 uppercase tracking-wide">Foreign Exchange</p>
                                    <p class="text-xs text-blue-500 mt-0.5">You can type your own rate or fetch a live suggestion</p>
                                </div>
                                <button type="button" @click="fetchLiveRate()"
                                    :disabled="rateLoading"
                                    class="inline-flex items-center gap-1 text-xs bg-white border border-blue-300 text-blue-600 hover:bg-blue-50 px-2 py-1 rounded-lg disabled:opacity-50">
                                    <svg x-show="!rateLoading" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    <svg x-show="rateLoading" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/></svg>
                                    <span x-text="rateLoading ? 'Fetching…' : 'Suggest Live Rate'"></span>
                                </button>
                            </div>
                            <p x-show="rateSource" class="text-xs text-blue-500 italic" x-text="rateSource"></p>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-medium text-gray-600 mb-1">
                                        Exchange Rate <span class="text-red-500">*</span>
                                        <span class="font-normal text-gray-400" x-text="fromCurrency && toCurrency ? '— 1 USD = ? TZS' : ''"></span>
                                    </label>
                                    <input type="number" name="exchange_rate" x-model="exchangeRate"
                                        @input="calcToAmount()"
                                        @change="calcToAmount()"
                                        min="0.000001" step="any" autocomplete="off"
                                        class="w-full border-2 border-blue-300 rounded-lg px-3 py-2 text-sm font-semibold focus:ring-2 focus:ring-blue-500 focus:border-blue-500 bg-white"
                                        placeholder="Enter rate, e.g. 2600">
                                    <p class="text-xs text-gray-400 mt-0.5">Rate is stored as TZS per 1 USD</p>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-600 mb-1">
                                        Destination Amount <span class="text-red-500">*</span>
                                        <span class="font-normal text-gray-400" x-text="toCurrency ? '(' + toCurrency + ')' : ''"></span>
                                    </label>
                                    <input type="number" name="to_amount" x-model="toAmount"
                                        @input="calcRateFromToAmount()"
                                        @change="calcRateFromToAmount()"
                                        min="0.01" step="any" autocomplete="off"
                                        class="w-full border-2 border-blue-300 rounded-lg px-3 py-2 text-sm font-semibold focus:ring-2 focus:ring-blue-500 focus:border-blue-500 bg-white"
                                        placeholder="0.00">
                                    <p class="text-xs text-gray-400 mt-0.5">Or type amount to derive rate</p>
                                </div>
                            </div>

                            <div x-show="amount && toAmount" class="text-xs text-blue-700 bg-blue-100 rounded-lg px-3 py-2 font-medium">
                                <span x-text="fromCurrency"></span> <span class="font-mono font-bold" x-text="Number(amount).toLocaleString('en',{minimumFractionDigits:2})"></span>
                                → <span x-text="toCurrency"></span> <span class="font-mono font-bold" x-text="Number(toAmount).toLocaleString('en',{minimumFractionDigits:2})"></span>
                                <span x-show="exchangeRate" class="ml-2 text-blue-500">(1 USD = <span x-text="Number(exchangeRate).toLocaleString('en',{minimumFractionDigits:4})"></span> TZS)</span>
                            </div>
                        </div>

                        {{-- Same-currency: pass amount as to_amount via hidden field (only rendered when NOT FX) --}}
                        <template x-if="!isFx">
                            <input type="hidden" name="to_amount" :value="amount">
                        </template>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Description / Reference</label>
                            <input type="text" name="description" maxlength="255"
                                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-red-500 focus:border-red-500"
                                placeholder="e.g. Monthly petty cash top-up">
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <button type="button" @click="transferOpen = false"
                            class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">
                            Cancel
                        </button>
                        <button type="submit" :disabled="isFx && (!exchangeRate || !toAmount)"
                            class="px-4 py-2 text-sm font-medium text-white bg-red-600 rounded-lg hover:bg-red-700 disabled:opacity-50 disabled:cursor-not-allowed">
                            Confirm Transfer
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- External Top-Up Modal --}}
        <div x-show="topUpOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/40" @click="topUpOpen = false"></div>
            <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-md p-6" @click.stop>
                <div class="flex items-center justify-between mb-5">
                    <h2 class="text-lg font-bold text-gray-900">Account Top-Up</h2>
                    <button @click="topUpOpen = false" class="text-gray-400 hover:text-gray-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('admin.accounting.bank-accounts.top-up') }}">
                    @csrf
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Account <span class="text-red-500">*</span></label>
                            <select name="bank_account_id" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-green-500 focus:border-green-500">
                                <option value="">— Select account —</option>
                                @foreach($accounts as $ba)
                                    <option value="{{ $ba->id }}">{{ $ba->name }} ({{ $ba->currency }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Amount <span class="text-red-500">*</span></label>
                            <input type="number" name="amount" min="0.01" step="0.01" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-green-500 focus:border-green-500" placeholder="0.00">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Source / Funding Type</label>
                            <input type="text" name="source" maxlength="255" placeholder="e.g. Loan, stakeholder support, cash injection" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-green-500 focus:border-green-500">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Date <span class="text-red-500">*</span></label>
                            <input type="date" name="topup_date" required value="{{ date('Y-m-d') }}" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-green-500 focus:border-green-500">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                            <input type="text" name="description" maxlength="255" placeholder="Notes for this top-up" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-green-500 focus:border-green-500">
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <button type="button" @click="topUpOpen = false" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">Cancel</button>
                        <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-green-600 rounded-lg hover:bg-green-700">Deposit to Account</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @if(session('success'))
    <div class="mb-4 bg-green-50 border border-green-200 rounded-lg px-4 py-3 text-sm text-green-700">{{ session('success') }}</div>
    @endif
    @if(session('error'))
    <div class="mb-4 bg-red-50 border border-red-200 rounded-lg px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
        @forelse($accounts as $ba)
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
            <div class="p-5">
                <div class="flex items-start justify-between mb-3">
                    <div>
                        <p class="font-bold text-gray-900">{{ $ba->name }}</p>
                        @if($ba->bank_name)
                        <p class="text-xs text-gray-500 mt-0.5">{{ $ba->bank_name }}{{ $ba->account_number ? ' — ' . $ba->account_number : '' }}</p>
                        @endif
                    </div>
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $ba->getTypeBadgeStyle() }}">
                        {{ $ba->getTypeLabel() }}
                    </span>
                </div>
                <div class="flex items-end justify-between">
                    <div>
                        <p class="text-xs text-gray-400 uppercase tracking-wide">Balance</p>
                        <p class="text-2xl font-bold {{ $ba->current_balance >= 0 ? 'text-gray-900' : 'text-red-600' }}">
                            {{ $ba->currency }} {{ number_format($ba->current_balance, 0) }}
                        </p>
                        @if($ba->account)
                        <p class="text-xs text-gray-400 mt-0.5">COA: {{ $ba->account->code }} {{ $ba->account->name }}</p>
                        @endif
                    </div>
                    @if(!$ba->is_active)
                    <span class="text-xs text-gray-400 italic">Inactive</span>
                    @endif
                </div>
            </div>
            <div class="border-t border-gray-100 px-5 py-3 flex justify-between items-center bg-gray-50">
                <a href="{{ route('admin.accounting.bank-accounts.show', $ba) }}" class="text-xs text-blue-600 hover:underline">View Transactions</a>
                <div class="flex gap-3">
                    <a href="{{ route('admin.accounting.bank-accounts.edit', $ba) }}" class="text-xs text-gray-500 hover:underline">Edit</a>
                    <form method="POST" action="{{ route('admin.accounting.bank-accounts.destroy', $ba) }}" onsubmit="return confirm('Delete this bank account?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-xs text-red-500 hover:underline">Delete</button>
                    </form>
                </div>
            </div>
        </div>
        @empty
        <div class="col-span-3 bg-white border border-gray-200 rounded-xl p-10 text-center text-gray-400">
            No bank accounts set up yet.
            <a href="{{ route('admin.accounting.bank-accounts.create') }}" class="text-red-600 hover:underline ml-1">Add one</a>
        </div>
        @endforelse
    </div>
</x-admin-layout>

<script>
window.transferModal = function () {
    const accountCurrencies = @json($accounts->pluck('currency', 'id'));

    return {
        transferOpen: false,
        topUpOpen: false,
        fromId: '',
        toId: '',
        fromCurrency: '',
        toCurrency: '',
        isFx: false,
        amount: '',
        exchangeRate: '',
        toAmount: '',
        rateLoading: false,
        rateSource: '',

        onAccountChange() {
            this.fromCurrency = this.fromId ? (accountCurrencies[this.fromId] ?? '') : '';
            this.toCurrency   = this.toId   ? (accountCurrencies[this.toId]   ?? '') : '';
            this.isFx = !!(this.fromCurrency && this.toCurrency && this.fromCurrency !== this.toCurrency);
            if (!this.isFx) { this.exchangeRate = ''; this.toAmount = ''; this.rateSource = ''; }
            if (this.isFx && this.fromCurrency && this.toCurrency) {
                this.fetchLiveRate();
            }
        },

        calcToAmount() {
            if (this.isFx && this.exchangeRate && this.amount) {
                const rate = parseFloat(this.exchangeRate);
                if (this.fromCurrency === 'TZS' && this.toCurrency !== 'TZS') {
                    this.toAmount = (parseFloat(this.amount) / rate).toFixed(2);
                } else if (this.fromCurrency !== 'TZS' && this.toCurrency === 'TZS') {
                    this.toAmount = (parseFloat(this.amount) * rate).toFixed(2);
                } else {
                    this.toAmount = parseFloat(this.amount).toFixed(2);
                }
            }
        },

        calcRateFromToAmount() {
            if (this.isFx && this.toAmount && this.amount && parseFloat(this.amount) > 0) {
                const sourceAmount = parseFloat(this.amount);
                const targetAmount = parseFloat(this.toAmount);
                if (this.fromCurrency === 'TZS' && this.toCurrency !== 'TZS') {
                    this.exchangeRate = (sourceAmount / targetAmount).toFixed(6);
                } else if (this.fromCurrency !== 'TZS' && this.toCurrency === 'TZS') {
                    this.exchangeRate = (targetAmount / sourceAmount).toFixed(6);
                }
            }
        },

        fetchLiveRate() {
            if (!this.fromCurrency || !this.toCurrency || this.fromCurrency === this.toCurrency) return;
            this.rateLoading = true;
            this.rateSource  = '';
            const from = this.fromCurrency;
            const to   = this.toCurrency;
            fetch(`https://open.er-api.com/v6/latest/${from}`)
                .then(r => r.json())
                .then(data => {
                    if (data.result === 'success' && data.rates && data.rates[to]) {
                        const liveRate = Number(data.rates[to]);
                        if (from === 'TZS' && to !== 'TZS') {
                            this.exchangeRate = (1 / liveRate).toFixed(6);
                            this.rateSource   = `Live rate: 1 USD = ${Number(this.exchangeRate).toLocaleString('en', {minimumFractionDigits:4})} TZS (open.er-api.com · ${data.time_last_update_utc ?? 'now'})`;
                        } else if (from !== 'TZS' && to === 'TZS') {
                            this.exchangeRate = liveRate.toFixed(6);
                            this.rateSource   = `Live rate: 1 USD = ${Number(this.exchangeRate).toLocaleString('en', {minimumFractionDigits:4})} TZS (open.er-api.com · ${data.time_last_update_utc ?? 'now'})`;
                        } else {
                            this.exchangeRate = liveRate.toFixed(6);
                            this.rateSource   = `Live rate: 1 USD = ${Number(this.exchangeRate).toLocaleString('en', {minimumFractionDigits:4})} TZS (open.er-api.com · ${data.time_last_update_utc ?? 'now'})`;
                        }
                        this.calcToAmount();
                    } else {
                        this.rateSource = 'Could not fetch live rate. Enter manually.';
                    }
                })
                .catch(() => { this.rateSource = 'Network error. Enter rate manually.'; })
                .finally(() => { this.rateLoading = false; });
        },
    };
};
</script>
