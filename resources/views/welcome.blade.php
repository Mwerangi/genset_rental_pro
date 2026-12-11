<x-layouts.public>
    <!-- Hero Section -->
    <section id="home" class="relative overflow-hidden text-gray-900" style="background: #f3f6fa url('{{ asset('images/hero-bg.svg') }}') center/cover no-repeat;">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 md:py-24 grid grid-cols-1 lg:grid-cols-2 gap-10 items-center">
            <div class="reveal">
                <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-red-50 border border-red-200 text-red-700 text-sm font-semibold mb-6">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z"/></svg>
                    <span>Tanzania's cold-chain power specialists</span>
                </div>
                <h1 class="text-4xl md:text-5xl xl:text-6xl font-extrabold leading-tight">
                    Power that keeps your cargo <span class="text-red-700">cold</span> — dock to destination.
                </h1>
                <p class="mt-6 text-lg text-gray-600 max-w-xl">
                    Clip-on and underslung generator sets for refrigerated transport. Delivered, installed and supported 24/7 across Tanzania.
                </p>
                <div class="mt-8 flex flex-wrap gap-4">
                    <button onclick="openQuoteModal()" class="inline-flex items-center gap-2 bg-red-700 hover:bg-red-800 text-white font-semibold px-8 py-4 rounded-lg transition-all shadow-md">
                        <span>Get Free Quote</span>
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                    </button>
                    <a href="#products" class="inline-flex items-center border-2 border-gray-300 text-gray-800 hover:bg-white font-semibold px-8 py-4 rounded-lg transition-all">View Generators</a>
                </div>
                <div class="mt-10 flex flex-wrap gap-x-8 gap-y-2 text-sm text-gray-600">
                    <span>✔ Premium equipment</span><span>✔ 24/7 breakdown support</span><span>✔ Nationwide delivery</span>
                </div>
            </div>
            <div class="reveal">
                <div class="relative mx-auto" style="max-width: 460px;">
                    <img src="{{ asset('images/hero-genset.png') }}" alt="Refrigerated container with generator set and crane truck" class="w-full rounded-3xl shadow-2xl object-cover" style="aspect-ratio: 4/5; object-position: 50% 55%;">
                    <div class="absolute -bottom-3 -left-3 bg-white rounded-xl shadow-lg px-4 py-2 text-sm font-semibold text-gray-800">❄ Reefer genset in the field</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Strip -->
    <section class="bg-white relative z-10">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white rounded-2xl shadow-2xl border border-gray-100 grid grid-cols-2 md:grid-cols-4 divide-x divide-gray-100 -mt-8">
                <div class="p-6 md:p-8 text-center"><div class="text-3xl md:text-4xl font-extrabold text-red-700"><span class="count" data-to="1000">0</span>+</div><div class="text-sm text-gray-500 mt-1">Successful rentals</div></div>
                <div class="p-6 md:p-8 text-center"><div class="text-3xl md:text-4xl font-extrabold text-red-700">24/7</div><div class="text-sm text-gray-500 mt-1">Breakdown support</div></div>
                <div class="p-6 md:p-8 text-center"><div class="text-3xl md:text-4xl font-extrabold text-red-700"><span class="count" data-to="2">0</span></div><div class="text-sm text-gray-500 mt-1">Generator types</div></div>
                <div class="p-6 md:p-8 text-center"><div class="text-3xl md:text-4xl font-extrabold text-red-700">TZ</div><div class="text-sm text-gray-500 mt-1">Nationwide delivery</div></div>
            </div>
        </div>
    </section>

    <!-- How It Works -->
    <section id="how" class="py-24 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-14 reveal">
                <div class="text-red-700 font-semibold text-sm uppercase tracking-wide">How it works</div>
                <h2 class="text-3xl md:text-4xl font-extrabold mt-2">From request to running in 4 steps</h2>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8 relative">
                <div class="hidden md:block absolute top-9 left-[12%] right-[12%] border-t-2 border-dashed border-red-200"></div>
                @foreach([['Request a quote','Tell us your trailer and route and we reply quickly.'],['Delivery & install','We deliver and fit the genset at your depot.'],['24/7 support','Roadside help and replacement units if needed.'],['Return & invoice','Simple return and a clear invoice in TZS or USD.']] as $i => $step)
                    <div class="text-center reveal relative">
                        <div class="w-[72px] h-[72px] mx-auto rounded-full bg-red-700 text-white text-2xl font-bold flex items-center justify-center shadow-lg">{{ $i + 1 }}</div>
                        <h3 class="font-bold mt-4">{{ $step[0] }}</h3>
                        <p class="text-sm text-gray-500 mt-1">{{ $step[1] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Why Choose Us Section -->
    <section id="services" class="py-24 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Section Title -->
            <div class="text-center mb-16">
                <div class="inline-flex items-center gap-2 px-4 py-2 bg-red-50 border border-red-100 rounded-full text-red-600 text-sm font-semibold mb-4">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z"/>
                    </svg>
                    <span>OUR VALUES</span>
                </div>
                <h2 class="text-4xl md:text-5xl font-bold text-gray-900 mb-4">
                    Why Choose <span class="text-red-600">Milele Power?</span>
                </h2>
                <p class="text-lg text-gray-600 max-w-3xl mx-auto">
                    Committed to delivering exceptional service that keeps your business running smoothly
                </p>
            </div>

            <!-- Services Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <!-- Quality -->
                <div class="group bg-white rounded-2xl p-8 border-2 border-gray-100 hover:border-red-500 hover:shadow-xl transition-all duration-300">
                    <div class="w-14 h-14 bg-red-100 rounded-xl flex items-center justify-center mb-6 group-hover:bg-red-600 group-hover:scale-110 transition-all duration-300">
                        <svg class="w-7 h-7 text-red-600 group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-3">Quality First</h3>
                    <p class="text-gray-600 leading-relaxed mb-4">
                        Premium generators maintained to the highest standards, ensuring optimal performance for your refrigerated transport needs.
                    </p>
                    <a href="#" class="inline-flex items-center gap-2 text-red-600 font-semibold text-sm hover:gap-3 transition-all">
                        <span>Learn More</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                        </svg>
                    </a>
                </div>

                <!-- Reliability -->
                <div class="group bg-white rounded-2xl p-8 border-2 border-gray-100 hover:border-red-500 hover:shadow-xl transition-all duration-300">
                    <div class="w-14 h-14 bg-red-100 rounded-xl flex items-center justify-center mb-6 group-hover:bg-red-600 group-hover:scale-110 transition-all duration-300">
                        <svg class="w-7 h-7 text-red-600 group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-3">Reliability</h3>
                    <p class="text-gray-600 leading-relaxed mb-4">
                        Dependable power solutions with 99.9% uptime guarantee. Your cargo stays protected, no matter what.
                    </p>
                    <a href="#" class="inline-flex items-center gap-2 text-red-600 font-semibold text-sm hover:gap-3 transition-all">
                        <span>Learn More</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                        </svg>
                    </a>
                </div>

                <!-- Customer Satisfaction -->
                <div class="group bg-white rounded-2xl p-8 border-2 border-gray-100 hover:border-red-500 hover:shadow-xl transition-all duration-300">
                    <div class="w-14 h-14 bg-red-100 rounded-xl flex items-center justify-center mb-6 group-hover:bg-red-600 group-hover:scale-110 transition-all duration-300">
                        <svg class="w-7 h-7 text-red-600 group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-3">Customer Satisfaction</h3>
                    <p class="text-gray-600 leading-relaxed mb-4">
                        24/7 dedicated support team available to address your concerns and ensure seamless operations.
                    </p>
                    <a href="#" class="inline-flex items-center gap-2 text-red-600 font-semibold text-sm hover:gap-3 transition-all">
                        <span>Learn More</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                        </svg>
                    </a>
                </div>

                <!-- Innovation -->
                <div class="group bg-white rounded-2xl p-8 border-2 border-gray-100 hover:border-red-500 hover:shadow-xl transition-all duration-300">
                    <div class="w-14 h-14 bg-red-100 rounded-xl flex items-center justify-center mb-6 group-hover:bg-red-600 group-hover:scale-110 transition-all duration-300">
                        <svg class="w-7 h-7 text-red-600 group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-3">Innovation</h3>
                    <p class="text-gray-600 leading-relaxed mb-4">
                        Latest technology and fuel-efficient generators that reduce costs while maximizing performance.
                    </p>
                    <a href="#" class="inline-flex items-center gap-2 text-red-600 font-semibold text-sm hover:gap-3 transition-all">
                        <span>Learn More</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                        </svg>
                    </a>
                </div>

                <!-- Safety -->
                <div class="group bg-white rounded-2xl p-8 border-2 border-gray-100 hover:border-red-500 hover:shadow-xl transition-all duration-300">
                    <div class="w-14 h-14 bg-red-100 rounded-xl flex items-center justify-center mb-6 group-hover:bg-red-600 group-hover:scale-110 transition-all duration-300">
                        <svg class="w-7 h-7 text-red-600 group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-3">Safety</h3>
                    <p class="text-gray-600 leading-relaxed mb-4">
                        Rigorous safety checks and compliance with international standards for secure operation.
                    </p>
                    <a href="#" class="inline-flex items-center gap-2 text-red-600 font-semibold text-sm hover:gap-3 transition-all">
                        <span>Learn More</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                        </svg>
                    </a>
                </div>

                <!-- Excellence -->
                <div class="group bg-white rounded-2xl p-8 border-2 border-gray-100 hover:border-red-500 hover:shadow-xl transition-all duration-300">
                    <div class="w-14 h-14 bg-red-100 rounded-xl flex items-center justify-center mb-6 group-hover:bg-red-600 group-hover:scale-110 transition-all duration-300">
                        <svg class="w-7 h-7 text-red-600 group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-3">Excellence</h3>
                    <p class="text-gray-600 leading-relaxed mb-4">
                        Continuous improvement and training ensure exceptional service that exceeds expectations.
                    </p>
                    <a href="#" class="inline-flex items-center gap-2 text-red-600 font-semibold text-sm hover:gap-3 transition-all">
                        <span>Learn More</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                        </svg>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Target Clients Section -->
    <section id="clients" class="py-24 bg-gray-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Section Title -->
            <div class="text-center mb-16">
                <div class="inline-flex items-center gap-2 px-4 py-2 bg-red-50 border border-red-100 rounded-full text-red-600 text-sm font-semibold mb-4">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M9 6a3 3 0 11-6 0 3 3 0 016 0zM17 6a3 3 0 11-6 0 3 3 0 016 0zM12.93 17c.046-.327.07-.66.07-1a6.97 6.97 0 00-1.5-4.33A5 5 0 0119 16v1h-6.07zM6 11a5 5 0 015 5v1H1v-1a5 5 0 015-5z"/>
                    </svg>
                    <span>OUR CLIENTS</span>
                </div>
                <h2 class="text-4xl md:text-5xl font-bold text-gray-900 mb-4">
                    Industries We <span class="text-red-600">Serve</span>
                </h2>
                <p class="text-lg text-gray-600 max-w-3xl mx-auto">
                    Specialized power solutions for diverse industries across Tanzania
                </p>
            </div>

            <!-- Clients Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div class="bg-white p-6 rounded-xl border-l-4 border-red-600 hover:shadow-xl transition-all duration-300 group">
                    <h3 class="text-lg font-bold text-gray-900 mb-2 group-hover:text-red-600 transition-colors">Meat & Poultry Distributors</h3>
                    <p class="text-gray-600 text-sm leading-relaxed">
                        Preserve freshness and quality during transport with reliable refrigeration power.
                    </p>
                </div>

                <div class="bg-white p-6 rounded-xl border-l-4 border-red-600 hover:shadow-xl transition-all duration-300 group">
                    <h3 class="text-lg font-bold text-gray-900 mb-2 group-hover:text-red-600 transition-colors">Dairy Products</h3>
                    <p class="text-gray-600 text-sm leading-relaxed">
                        Maintain optimal temperatures for milk, yogurt, and cheese throughout the cold chain.
                    </p>
                </div>

                <div class="bg-white p-6 rounded-xl border-l-4 border-red-600 hover:shadow-xl transition-all duration-300 group">
                    <h3 class="text-lg font-bold text-gray-900 mb-2 group-hover:text-red-600 transition-colors">Seafood & Fish</h3>
                    <p class="text-gray-600 text-sm leading-relaxed">
                        Critical power backup ensuring seafood stays frozen from port to market.
                    </p>
                </div>

                <div class="bg-white p-6 rounded-xl border-l-4 border-red-600 hover:shadow-xl transition-all duration-300 group">
                    <h3 class="text-lg font-bold text-gray-900 mb-2 group-hover:text-red-600 transition-colors">Fruits & Vegetables</h3>
                    <p class="text-gray-600 text-sm leading-relaxed">
                        Extend shelf life and reduce spoilage with precise temperature control.
                    </p>
                </div>

                <div class="bg-white p-6 rounded-xl border-l-4 border-red-600 hover:shadow-xl transition-all duration-300 group">
                    <h3 class="text-lg font-bold text-gray-900 mb-2 group-hover:text-red-600 transition-colors">Pharmaceuticals</h3>
                    <p class="text-gray-600 text-sm leading-relaxed">
                        Ensure temperature-sensitive medications remain effective with uninterrupted power.
                    </p>
                </div>

                <div class="bg-white p-6 rounded-xl border-l-4 border-red-600 hover:shadow-xl transition-all duration-300 group">
                    <h3 class="text-lg font-bold text-gray-900 mb-2 group-hover:text-red-600 transition-colors">Frozen Food Chains</h3>
                    <p class="text-gray-600 text-sm leading-relaxed">
                        Comprehensive power solutions for supermarkets and restaurant supply chains.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Products Section -->
    <section id="products" class="py-24 bg-gray-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Section Title -->
            <div class="text-center mb-16">
                <div class="inline-flex items-center gap-2 px-4 py-2 bg-red-50 border border-red-100 rounded-full text-red-600 text-sm font-semibold mb-4">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M6 2a2 2 0 00-2 2v12a2 2 0 002 2h8a2 2 0 002-2V7.414A2 2 0 0015.414 6L12 2.586A2 2 0 0010.586 2H6zm5 6a1 1 0 10-2 0v3.586l-1.293-1.293a1 1 0 10-1.414 1.414l3 3a1 1 0 001.414 0l3-3a1 1 0 00-1.414-1.414L11 11.586V8z"/>
                    </svg>
                    <span>OUR EQUIPMENT</span>
                </div>
                <h2 class="text-4xl md:text-5xl font-bold text-gray-900 mb-4">
                    Generator <span class="text-red-600">Solutions</span>
                </h2>
                <p class="text-lg text-gray-600 max-w-3xl mx-auto">
                    High-performance generators designed specifically for refrigerated transport
                </p>
            </div>

            <!-- Products Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 max-w-6xl mx-auto">
                <!-- Clip-on Gensets -->
                <div class="group bg-white rounded-2xl overflow-hidden shadow-lg hover:shadow-2xl transition-all duration-300">
                    <!-- Clean Header with Icon -->
                    <div class="bg-gradient-to-br from-red-50 to-white p-8 border-b-4 border-red-600">
                        <div class="flex items-start gap-4">
                            <div class="w-16 h-16 bg-red-600 rounded-xl flex items-center justify-center flex-shrink-0 shadow-lg group-hover:scale-110 transition-transform">
                                <svg class="w-8 h-8 text-white" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z"/>
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-2xl font-bold text-gray-900 mb-2">Clip-on Generator Sets</h3>
                                <p class="text-gray-600">External mounting solution for maximum versatility</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Content -->
                    <div class="p-8">
                        <h4 class="text-sm font-semibold text-gray-500 uppercase tracking-wider mb-4">Key Features</h4>
                        <ul class="space-y-4 mb-8">
                            <li class="flex items-start gap-3">
                                <svg class="w-6 h-6 text-red-600 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                                </svg>
                                <span class="text-gray-700 text-base">Diesel powered, self-contained units</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <svg class="w-6 h-6 text-red-600 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                                </svg>
                                <span class="text-gray-700 text-base">Easy installation on any reefer unit</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <svg class="w-6 h-6 text-red-600 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                                </svg>
                                <span class="text-gray-700 text-base">Fuel-efficient operation</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <svg class="w-6 h-6 text-red-600 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                                </svg>
                                <span class="text-gray-700 text-base">24/7 monitoring and support</span>
                            </li>
                        </ul>
                        <button onclick="openQuoteModal()" class="group/btn w-full bg-red-600 hover:bg-red-700 text-white font-semibold py-4 px-6 rounded-xl shadow-md hover:shadow-xl transform hover:-translate-y-1 transition-all duration-200 flex items-center justify-center gap-2">
                            <span>Request Clip-on Genset</span>
                            <svg class="w-5 h-5 group-hover/btn:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Underslung Gensets -->
                <div class="group bg-white rounded-2xl overflow-hidden shadow-lg hover:shadow-2xl transition-all duration-300">
                    <!-- Clean Header with Icon -->
                    <div class="bg-gradient-to-br from-gray-50 to-white p-8 border-b-4 border-gray-900">
                        <div class="flex items-start gap-4">
                            <div class="w-16 h-16 bg-gray-900 rounded-xl flex items-center justify-center flex-shrink-0 shadow-lg group-hover:scale-110 transition-transform">
                                <svg class="w-8 h-8 text-white" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z"/>
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-2xl font-bold text-gray-900 mb-2">Underslung Generator Sets</h3>
                                <p class="text-gray-600">Chassis-mounted solution with space-saving design</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Content -->
                    <div class="p-8">
                        <h4 class="text-sm font-semibold text-gray-500 uppercase tracking-wider mb-4">Key Features</h4>
                        <ul class="space-y-4 mb-8">
                            <li class="flex items-start gap-3">
                                <svg class="w-6 h-6 text-gray-900 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                                </svg>
                                <span class="text-gray-700 text-base">Maximizes cargo space</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <svg class="w-6 h-6 text-gray-900 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                                </svg>
                                <span class="text-gray-700 text-base">Protected from elements and damage</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <svg class="w-6 h-6 text-gray-900 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                                </svg>
                                <span class="text-gray-700 text-base">Reduced noise levels</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <svg class="w-6 h-6 text-gray-900 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                                </svg>
                                <span class="text-gray-700 text-base">Improved aerodynamics</span>
                            </li>
                        </ul>
                        <button onclick="openQuoteModal()" class="group/btn w-full bg-gray-900 hover:bg-black text-white font-semibold py-4 px-6 rounded-xl shadow-md hover:shadow-xl transform hover:-translate-y-1 transition-all duration-200 flex items-center justify-center gap-2">
                            <span>Request Underslung Genset</span>
                            <svg class="w-5 h-5 group-hover/btn:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                            </svg>
                        </button>
                    </div>
                </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonials (add entries to show this section) -->
    @php
        $testimonials = [
            // ['quote' => '...', 'name' => '...', 'role' => 'Company / Industry'],
        ];
    @endphp
    @if(count($testimonials))
    <section id="testimonials" class="py-24 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h2 class="text-3xl md:text-4xl font-extrabold mb-12 reveal">What our clients say</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 text-left">
                @foreach($testimonials as $t)
                    <div class="bg-gray-50 rounded-2xl p-7 reveal">
                        <div class="text-yellow-400 mb-2">★★★★★</div>
                        <p class="text-gray-600 text-sm">“{{ $t['quote'] }}”</p>
                        <div class="mt-4 text-sm font-bold">{{ $t['name'] }} <span class="font-normal text-gray-400">· {{ $t['role'] }}</span></div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    <!-- CTA Section -->
    <section class="relative py-24 bg-gradient-to-br from-white via-gray-50 to-white overflow-hidden">
        <!-- Red Dot Pattern Overlay -->
        <div class="absolute inset-0 opacity-[0.08]">
            <div class="absolute inset-0" style="background-image: radial-gradient(circle at 2px 2px, #DC2626 2px, transparent 0); background-size: 40px 40px;"></div>
        </div>
        
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="bg-white rounded-2xl p-12 md:p-16 shadow-xl border border-gray-200">
                <!-- Content -->
                <div class="text-center">
                    <div class="inline-flex items-center gap-2 px-3 py-1 bg-gray-100 rounded-full text-gray-600 text-xs font-medium mb-6">
                        <span>GET STARTED TODAY</span>
                    </div>
                    
                    <h2 class="text-3xl md:text-5xl font-bold mb-6 text-gray-900">
                        Ready to Power Your Business?
                    </h2>
                    
                    <div class="mb-10">
                        <p class="text-base md:text-lg text-gray-600 mx-auto" style="max-width: 600px;">
                            Get a free consultation and discover the perfect generator solution for your refrigerated transport needs.
                        </p>
                    </div>
                    
                    <div class="flex flex-col sm:flex-row gap-4 justify-center items-center mb-12">
                        <button onclick="openQuoteModal()" class="inline-flex items-center gap-2 bg-red-600 hover:bg-red-700 text-white font-semibold px-8 py-4 rounded-xl transition-all shadow-lg hover:shadow-xl group">
                            <span>Get Your Free Quote</span>
                            <svg class="w-5 h-5 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                            </svg>
                        </button>
                        <a href="#contact" class="inline-flex items-center gap-2 bg-white hover:bg-gray-50 text-gray-900 font-semibold px-8 py-4 rounded-xl transition-all border border-gray-300 hover:border-gray-400">
                            <span>Contact Us</span>
                        </a>
                    </div>
                    
                    <!-- Trust Indicators -->
                    <div class="flex flex-wrap justify-center gap-12 pt-8 border-t border-gray-200">
                        <div class="text-center">
                            <div class="text-2xl font-bold text-gray-900 mb-1">1000+</div>
                            <div class="text-sm text-gray-600">Successful Rentals</div>
                        </div>
                        <div class="text-center">
                            <div class="text-2xl font-bold text-gray-900 mb-1">24/7</div>
                            <div class="text-sm text-gray-600">Support Available</div>
                        </div>
                        <div class="text-center">
                            <div class="text-2xl font-bold text-gray-900 mb-1">99.9%</div>
                            <div class="text-sm text-gray-600">Uptime Guarantee</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FAQ -->
    <section id="faq" class="py-24 bg-gray-50">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <h2 class="text-3xl font-extrabold text-center mb-10 reveal">Frequently asked questions</h2>
            <div class="space-y-3">
                @foreach([
                    ['How is hire priced?','Hire is charged per day for the agreed period. Invoices can be issued in TZS or USD.'],
                    ['Is a deposit required?','A refundable deposit may be requested before delivery and is returned on safe return of the unit. Request a quote for the details.'],
                    ['What if I keep the unit longer than agreed?','Extra days are billed at the agreed rate on a separate invoice.'],
                    ['Do you deliver outside Dar es Salaam?','Yes, we deliver across Tanzania, subject to route and schedule.'],
                ] as $f)
                    <details class="bg-white border border-gray-200 rounded-xl p-5">
                        <summary class="font-semibold cursor-pointer">{{ $f[0] }}</summary>
                        <p class="text-gray-500 text-sm mt-3">{{ $f[1] }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section id="contact" class="py-24 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Section Title -->
            <div class="text-center mb-16">
                <div class="inline-flex items-center gap-2 px-4 py-2 bg-red-50 border border-red-100 rounded-full text-red-600 text-sm font-semibold mb-4">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M2.003 5.884L10 9.882l7.997-3.998A2 2 0 0016 4H4a2 2 0 00-1.997 1.884z"/>
                        <path d="M18 8.118l-8 4-8-4V14a2 2 0 002 2h12a2 2 0 002-2V8.118z"/>
                    </svg>
                    <span>GET IN TOUCH</span>
                </div>
                <h2 class="text-4xl md:text-5xl font-bold mb-4 text-gray-900">
                    Contact <span class="text-red-600">Milele Power</span>
                </h2>
                <div class="mb-4">
                    <p class="text-lg text-gray-600 mx-auto" style="max-width: 600px;">
                        We're here to help you keep your cold chain running smoothly
                    </p>
                </div>
            </div>

            <!-- Contact Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 max-w-5xl mx-auto">
                <div class="group bg-white rounded-2xl p-8 border-2 border-gray-200 hover:border-red-600 hover:shadow-xl transition-all duration-300 text-center">
                    <div class="w-16 h-16 bg-red-100 group-hover:bg-red-600 rounded-2xl flex items-center justify-center mx-auto mb-6 transition-all duration-300 group-hover:scale-110">
                        <svg class="w-8 h-8 text-red-600 group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold mb-3 text-gray-900 group-hover:text-red-600 transition-colors">Our Location</h3>
                    <p class="text-gray-600 text-sm leading-relaxed">
                        Plot No. 80, Mikocheni<br>
                        Dar es Salaam, Tanzania
                    </p>
                </div>

                <div class="group bg-white rounded-2xl p-8 border-2 border-gray-200 hover:border-red-600 hover:shadow-xl transition-all duration-300 text-center">
                    <div class="w-16 h-16 bg-red-100 group-hover:bg-red-600 rounded-2xl flex items-center justify-center mx-auto mb-6 transition-all duration-300 group-hover:scale-110">
                        <svg class="w-8 h-8 text-red-600 group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold mb-3 text-gray-900 group-hover:text-red-600 transition-colors">Email Us</h3>
                    <p class="text-gray-600 text-sm leading-relaxed">
                        info@milelepower.co.tz<br>
                        support@milelepower.co.tz
                    </p>
                </div>

                <div class="group bg-white rounded-2xl p-8 border-2 border-gray-200 hover:border-red-600 hover:shadow-xl transition-all duration-300 text-center">
                    <div class="w-16 h-16 bg-red-100 group-hover:bg-red-600 rounded-2xl flex items-center justify-center mx-auto mb-6 transition-all duration-300 group-hover:scale-110">
                        <svg class="w-8 h-8 text-red-600 group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold mb-3 text-gray-900 group-hover:text-red-600 transition-colors">Business Hours</h3>
                    <p class="text-gray-600 text-sm leading-relaxed">
                        24/7 Emergency Support<br>
                        Office: Mon-Fri, 8AM-6PM
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Instagram Feed Section -->
    @if(!empty($instagramPosts ?? []))
    <section id="instagram" class="py-24 bg-gray-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-14">
                <span class="inline-block px-4 py-1.5 bg-red-100 text-red-600 rounded-full text-sm font-semibold mb-4">Follow Us</span>
                <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-3">Latest from Instagram</h2>
                <p class="text-gray-600 max-w-2xl mx-auto">See our generators in action and stay updated with our latest projects.</p>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                @foreach($instagramPosts as $post)
                    <a href="{{ $post['permalink'] }}" target="_blank" rel="noopener"
                       class="group relative block aspect-square overflow-hidden rounded-2xl border-2 border-gray-200 hover:border-red-600 transition-all duration-300">
                        <img src="{{ $post['image'] }}" alt="{{ \Illuminate\Support\Str::limit($post['caption'], 80) }}"
                             loading="lazy"
                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                        <div class="absolute inset-0 bg-black/0 group-hover:bg-black/40 transition-all duration-300 flex items-center justify-center">
                            <svg class="w-8 h-8 text-white opacity-0 group-hover:opacity-100 transition-opacity" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z"/>
                            </svg>
                        </div>
                    </a>
                @endforeach
            </div>

            @if(config('services.instagram.profile_url'))
            <div class="text-center mt-10">
                <a href="{{ config('services.instagram.profile_url') }}" target="_blank" rel="noopener"
                   class="inline-flex items-center gap-2 px-6 py-3 bg-red-600 text-white rounded-xl font-semibold hover:bg-red-700 transition-colors">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0z"/></svg>
                    Follow us on Instagram
                </a>
            </div>
            @endif
        </div>
    </section>
    @endif

    <!-- Floating quote button -->
    <button onclick="openQuoteModal()" class="fixed bottom-6 right-6 z-40 bg-red-700 hover:bg-red-800 text-white rounded-full shadow-2xl px-5 py-3 font-semibold text-sm">Get Free Quote</button>

    @push('styles')
    <style>
        html { scroll-behavior: smooth; }
        .reveal { opacity: 0; transform: translateY(24px); transition: opacity .7s ease, transform .7s ease; }
        .reveal.in { opacity: 1; transform: none; }
        @media (prefers-reduced-motion: reduce) { .reveal { opacity: 1; transform: none; transition: none; } }
    </style>
    @endpush

    @push('scripts')
    <script>
        (function () {
            var io = new IntersectionObserver(function (es) { es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } }); }, {threshold: .15});
            document.querySelectorAll('.reveal').forEach(function (el) { io.observe(el); });
            var cio = new IntersectionObserver(function (es) {
                es.forEach(function (e) {
                    if (!e.isIntersecting) return;
                    var el = e.target, to = +el.dataset.to, n = 0, step = Math.max(1, Math.round(to / 60));
                    var t = setInterval(function () { n = Math.min(to, n + step); el.textContent = n.toLocaleString(); if (n >= to) clearInterval(t); }, 20);
                    cio.unobserve(el);
                });
            }, {threshold: .6});
            document.querySelectorAll('.count').forEach(function (el) { cio.observe(el); });
        })();
    </script>
    @endpush
</x-layouts.public>
