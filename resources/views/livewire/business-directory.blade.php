<div
    class="w-full max-w-[1600px] mx-auto flex flex-col md:flex-row min-h-[calc(100vh-73px)] relative bg-white border-x border-gray-200/80 font-sans">
    <div
        class="w-full max-w-[1600px] mx-auto flex flex-col md:flex-row md:h-[calc(100vh-100px)] md:overflow-hidden relative bg-white border-x border-gray-200/80 font-sans">

        <!-- Mobile Map/List Toggle Floating Button -->
        <div class="md:hidden fixed bottom-6 left-1/2 -translate-x-1/2 z-40">
            <button wire:click="toggleMobileMap"
                class="bg-ink hover:bg-black text-white px-6 py-3 rounded-full shadow-2xl font-bold text-sm flex items-center gap-2 border border-gray-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-city-accent transition-all active:scale-95">
                @if($showMapOnMobile)
                    <svg class="w-4 h-4 text-city-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                    <span>Show Directory List</span>
                @else
                    <svg class="w-4 h-4 text-city-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                    </svg>
                    <span>View on Map</span>
                @endif
            </button>
        </div>

        <!-- Left Column: Filters and Business List -->
        <div
            class="w-full md:w-[460px] lg:w-[500px] xl:w-[540px] flex-shrink-0 flex flex-col bg-white border-r border-gray-200/80 {{ $showMapOnMobile ? 'hidden md:flex' : 'flex' }}">
            <div
                class="w-full md:w-[460px] lg:w-[500px] xl:w-[540px] flex-shrink-0 flex flex-col md:h-full bg-white border-r border-gray-200/80 {{ $showMapOnMobile ? 'hidden md:flex' : 'flex' }}">

                <!-- Filters Header (Sticky) -->
                <div class="p-5 sm:p-6 border-b border-gray-200/80 sticky top-[73px] z-20 bg-white/95 backdrop-blur-md">
                    <!-- Filters Header (Static Top Header inside Column) -->
                    <div class="p-5 sm:p-6 border-b border-gray-200/80 bg-white flex-shrink-0 z-10 shadow-2xs">

                        <!-- Top Row: Title, Counter & Add Business -->
                        <div class="flex items-center justify-between gap-3 mb-4">
                            <div>
                                <h1
                                    class="text-xl sm:text-2xl font-extrabold text-ink tracking-tight flex items-center gap-2">
                                    <span>Ujjain Directory</span>
                                    <span
                                        class="text-xs font-bold text-gray-500 bg-gray-100 px-2.5 py-0.5 rounded-full border border-gray-200/60">
                                        {{ $businesses->total() }}
                                    </span>
                                </h1>
                                <p class="text-xs text-gray-500 mt-0.5">Verified local businesses, services & places</p>
                            </div>
                            <a href="{{ route('directory.register') }}"
                                class="bg-city-accent hover:bg-city-accent-hover text-white shadow-xs px-3.5 py-2 rounded-xl font-bold text-xs flex items-center gap-1.5 transition-all hover:scale-[1.02] flex-shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                        d="M12 4v16m8-8H4" />
                                </svg>
                                <span>List Business</span>
                            </a>
                        </div>

                        <!-- Search Input -->
                        <div class="relative mb-3">
                            <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none"
                                stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                            <input type="text" wire:model.live.debounce.300ms="search"
                                placeholder="Search by name, service, or locality..."
                                class="w-full pl-10 pr-10 py-2.5 border border-gray-200 bg-gray-50/80 rounded-xl font-sans text-xs sm:text-sm focus:bg-white focus:border-city-accent focus:ring-1 focus:ring-city-accent transition-all text-ink placeholder-gray-400">
                            @if($search)
                                <button wire:click="$set('search', '')"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-ink p-1">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            @endif
                        </div>

                        <!-- Popular Category Quick Chips -->
                        <div class="flex items-center gap-1.5 overflow-x-auto pb-2 scrollbar-none text-xs">
                            <button wire:click="setCategory('')"
                                class="px-3 py-1.5 rounded-lg font-medium whitespace-nowrap transition-colors flex-shrink-0 {{ empty($category) ? 'bg-ink text-white font-bold' : 'bg-gray-100 hover:bg-gray-200 text-gray-600' }}">
                                All Places
                            </button>
                            @foreach($categories->take(6) as $cat)
                                @php
                                    $cleanCatName = last(explode('>', $cat->name));
                                @endphp
                                <button wire:click="setCategory('{{ $cat->id }}')"
                                    class="px-3 py-1.5 rounded-lg font-medium whitespace-nowrap transition-colors flex-shrink-0 {{ $category == $cat->id ? 'bg-city-accent text-white font-bold shadow-xs' : 'bg-gray-100 hover:bg-gray-200 text-gray-600' }}">
                                    {{ $cleanCatName }}
                                </button>
                            @endforeach
                        </div>

                        <!-- Detailed Dropdown Filters -->
                        <div class="grid grid-cols-2 gap-2 mt-2">
                            <!-- Category Select -->
                            <select wire:model.live="category"
                                class="w-full px-3 py-2 border border-gray-200 bg-gray-50/80 rounded-xl font-sans text-xs focus:bg-white focus:border-city-accent focus:ring-1 focus:ring-city-accent transition-all text-gray-700 cursor-pointer">
                                <option value="">All Categories</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ str_replace('>', ' › ', $cat->name) }}</option>
                                @endforeach
                            </select>

                            <!-- Neighborhood Select -->
                            <select wire:model.live="neighborhood"
                                class="w-full px-3 py-2 border border-gray-200 bg-gray-50/80 rounded-xl font-sans text-xs focus:bg-white focus:border-city-accent focus:ring-1 focus:ring-city-accent transition-all text-gray-700 cursor-pointer">
                                <option value="">All Neighborhoods</option>
                                @foreach($neighborhoods as $hood)
                                    <option value="{{ $hood->id }}">{{ $hood->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Active Filters Row -->
                        @if($search || $category || $neighborhood)
                            <div class="flex items-center flex-wrap gap-2 pt-3 mt-3 border-t border-gray-100 text-xs">
                                <span class="text-gray-400 font-medium text-[11px] uppercase tracking-wider">Filtered
                                    by:</span>

                                @if($search)
                                    <span
                                        class="inline-flex items-center gap-1 bg-gray-100 text-gray-700 px-2 py-0.5 rounded-md text-xs">
                                        "{{ $search }}"
                                        <button wire:click="$set('search', '')"
                                            class="text-gray-400 hover:text-ink">&times;</button>
                                    </span>
                                @endif

                                @if($category)
                                    @php
                                        $catModel = $categories->firstWhere('id', $category);
                                    @endphp
                                    <span
                                        class="inline-flex items-center gap-1 bg-city-accent/10 text-city-accent font-semibold px-2 py-0.5 rounded-md text-xs">
                                        {{ $catModel ? last(explode('>', $catModel->name)) : 'Category' }}
                                        <button wire:click="setCategory('')"
                                            class="text-city-accent hover:text-ink">&times;</button>
                                    </span>
                                @endif

                                @if($neighborhood)
                                    @php
                                        $hoodModel = $neighborhoods->firstWhere('id', $neighborhood);
                                    @endphp
                                    <span
                                        class="inline-flex items-center gap-1 bg-gray-100 text-gray-700 px-2 py-0.5 rounded-md text-xs">
                                        {{ $hoodModel?->name ?? 'Locality' }}
                                        <button wire:click="$set('neighborhood', '')"
                                            class="text-gray-400 hover:text-ink">&times;</button>
                                    </span>
                                @endif

                                <button wire:click="clearFilters"
                                    class="text-city-accent hover:underline text-xs font-semibold ml-auto">
                                    Clear all
                                </button>
                            </div>
                        @endif
                    </div>

                    <!-- Business List Column -->
                    <div class="flex-grow overflow-y-auto relative p-4 sm:p-5">
                        <!-- Loading overlay -->
                        <div wire:loading
                            class="absolute inset-0 bg-white/70 z-20 flex items-center justify-center backdrop-blur-2xs">
                            <div
                                class="animate-spin rounded-full h-8 w-8 border-2 border-city-accent border-t-transparent">
                            </div>
                        </div>

                        <div class="flex flex-col gap-3.5">
                            @forelse($businesses as $business)
                                @php
                                    $cleanPhone = $business->phone ? preg_replace('/[^0-9+]/', '', $business->phone) : null;
                                    $firstCat = $business->categories->first();
                                    $firstHood = $business->neighborhoods->first();
                                @endphp

                                <div id="business-card-{{ $business->id }}"
                                    class="group bg-white rounded-2xl p-4 border border-gray-100 hover:border-gray-200 hover:shadow-md transition-all duration-200 relative">
                                    <div class="flex gap-4">
                                        <!-- Thumbnail (Left) -->
                                        <a href="{{ route('directory.show', $business->slug) }}"
                                            class="flex-shrink-0 block relative">
                                            <div
                                                class="w-24 h-24 sm:w-28 sm:h-28 rounded-xl overflow-hidden bg-gray-50 border border-gray-100 relative shadow-2xs">
                                                @if($business->hasMedia('cover'))
                                                    <img src="{{ $business->getFirstMediaUrl('cover') }}"
                                                        class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105"
                                                        alt="{{ $business->name }}">
                                                @elseif($business->hasMedia('logo'))
                                                    <img src="{{ $business->getFirstMediaUrl('logo') }}"
                                                        class="w-full h-full object-contain p-2" alt="{{ $business->name }}">
                                                @else
                                                    <div
                                                        class="w-full h-full bg-gradient-to-br from-slate-100 to-gray-200 flex items-center justify-center text-gray-500 font-extrabold text-2xl">
                                                        {{ strtoupper(substr($business->name, 0, 2)) }}
                                                    </div>
                                                @endif

                                                @if($business->is_featured)
                                                    <span
                                                        class="absolute top-1 left-1 bg-amber-500 text-white text-[9px] font-bold px-1.5 py-0.5 rounded shadow-2xs">
                                                        Featured
                                                    </span>
                                                @endif
                                            </div>
                                        </a>

                                        <!-- Business Content (Right) -->
                                        <div class="flex-grow flex flex-col justify-between overflow-hidden">
                                            <div>
                                                <!-- Category & Locality Bar -->
                                                <div class="flex items-center gap-1.5 text-xs text-gray-500 mb-1">
                                                    @if($firstCat)
                                                        <span
                                                            class="font-medium text-gray-700 bg-gray-100 px-2 py-0.5 rounded text-[11px] truncate max-w-[120px]">
                                                            {{ last(explode('>', $firstCat->name)) }}
                                                        </span>
                                                    @endif
                                                    @if($firstHood)
                                                        <span class="text-gray-300">&middot;</span>
                                                        <span
                                                            class="truncate text-[11px] text-gray-500">{{ $firstHood->name }}</span>
                                                    @endif
                                                </div>

                                                <!-- Business Title -->
                                                <h3
                                                    class="font-bold text-base sm:text-lg text-ink truncate mb-1.5 group-hover:text-city-accent transition-colors">
                                                    <a href="{{ route('directory.show', $business->slug) }}">
                                                        {{ $business->name }}
                                                    </a>
                                                </h3>

                                                <!-- Rating Stars & Reviews -->
                                                <div class="flex items-center gap-1.5 text-xs mb-1.5">
                                                    <div class="flex items-center text-amber-500">
                                                        <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 20 20">
                                                            <path
                                                                d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                                        </svg>
                                                    </div>
                                                    <span
                                                        class="font-bold text-ink">{{ $business->reviews_avg_rating ? number_format($business->reviews_avg_rating, 1) : '5.0' }}</span>
                                                    <span class="text-gray-400">({{ $business->reviews_count }})</span>

                                                    @if($business->status === 'claimed' || $business->status === 'published')
                                                        <span class="text-gray-300 mx-1">&middot;</span>
                                                        <span
                                                            class="inline-flex items-center gap-0.5 text-[10px] font-bold text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-100">
                                                            <svg class="w-3 h-3 text-emerald-600 fill-current"
                                                                viewBox="0 0 20 20">
                                                                <path fill-rule="evenodd"
                                                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                                                    clip-rule="evenodd" />
                                                            </svg>
                                                            Verified
                                                        </span>
                                                    @endif
                                                </div>

                                                <!-- Address Snippet -->
                                                <p class="text-xs text-gray-500 line-clamp-1 flex items-center gap-1">
                                                    <svg class="w-3.5 h-3.5 text-gray-400 flex-shrink-0" fill="none"
                                                        stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2"
                                                            d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    </svg>
                                                    {{ $business->address ?: 'Ujjain, Madhya Pradesh' }}
                                                </p>
                                            </div>

                                            <!-- Bottom Quick Actions -->
                                            <div
                                                class="flex items-center justify-between pt-2.5 mt-2 border-t border-gray-50 text-xs">
                                                <div class="flex items-center gap-2">
                                                    @if($business->phone)
                                                        <a href="tel:{{ $cleanPhone }}"
                                                            class="inline-flex items-center gap-1 text-ink hover:text-city-accent font-semibold px-2 py-1 rounded bg-gray-50 hover:bg-gray-100 transition-colors"
                                                            title="Call {{ $business->name }}">
                                                            <svg class="w-3.5 h-3.5 text-emerald-600" fill="none"
                                                                stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                    stroke-width="2"
                                                                    d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                                                            </svg>
                                                            Call
                                                        </a>
                                                    @endif
                                                    @if($business->lat && $business->lng)
                                                        <a href="https://www.google.com/maps/dir/?api=1&destination={{ $business->lat }},{{ $business->lng }}"
                                                            target="_blank" rel="noopener noreferrer"
                                                            class="inline-flex items-center gap-1 text-gray-600 hover:text-ink font-medium px-2 py-1 rounded hover:bg-gray-50 transition-colors"
                                                            title="Directions">
                                                            <svg class="w-3.5 h-3.5 text-city-accent" fill="none"
                                                                stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                    stroke-width="2"
                                                                    d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                                                            </svg>
                                                            Map
                                                        </a>
                                                    @endif
                                                </div>

                                                <a href="{{ route('directory.show', $business->slug) }}"
                                                    class="text-city-accent hover:text-city-accent-hover font-bold inline-flex items-center gap-0.5 group-hover:translate-x-0.5 transition-transform">
                                                    View &rarr;
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div
                                    class="text-center py-16 px-6 bg-gray-50/70 rounded-3xl border border-dashed border-gray-200">
                                    <div
                                        class="w-14 h-14 bg-white rounded-2xl flex items-center justify-center mx-auto mb-3 border border-gray-200/60 shadow-2xs text-gray-400">
                                        <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                        </svg>
                                    </div>
                                    <h3 class="text-base font-bold text-ink mb-1">No businesses match your search</h3>
                                    <p class="text-xs text-gray-500 max-w-xs mx-auto leading-relaxed mb-4">Try clearing
                                        filters or search by a broader keyword.</p>
                                    <button wire:click="clearFilters"
                                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-ink hover:bg-black text-white text-xs font-bold transition-all shadow-xs">
                                        Clear all filters
                                    </button>
                                </div>
                            @endforelse
                        </div>

                        @if($businesses->hasPages())
                            <div class="pt-6 pb-2">
                                {{ $businesses->links() }}
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Right Column: Interactive Map -->
                <div
                    class="flex-grow h-[calc(100vh-73px)] sticky top-[73px] {{ $showMapOnMobile ? 'block' : 'hidden md:block' }} bg-gray-100">
                    <div
                        class="flex-grow md:h-full {{ $showMapOnMobile ? 'block h-[calc(100vh-140px)]' : 'hidden md:block' }} bg-gray-100 relative">
                        <x-directory-map :initial-markers="$mapBusinesses" />
                    </div>

                </div>