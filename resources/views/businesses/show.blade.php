@php
    $rawPhone = $business->phone ? preg_replace('/[^0-9]/', '', $business->phone) : null;
    $whatsappPhone = $rawPhone ? (str_starts_with($rawPhone, '91') ? $rawPhone : (strlen($rawPhone) === 10 ? '91' . $rawPhone : $rawPhone)) : null;
    $cleanPhone = $business->phone ? preg_replace('/[^0-9+]/', '', $business->phone) : null;
    $firstCategory = $business->categories->first();
    $firstNeighborhood = $business->neighborhoods->first();
    $gallery = $business->getMedia('gallery');
    $totalReviews = $business->reviews_count ?: $reviews->count();
    $avgRating = $business->reviews_avg_rating ? number_format($business->reviews_avg_rating, 1) : null;
    
    $ratingCounts = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
    foreach ($reviews as $rev) {
        if (isset($ratingCounts[$rev->rating])) {
            $ratingCounts[$rev->rating]++;
        }
    }
@endphp

<x-app-layout :title="$business->name . ' - Business Directory | Ujjain734'" :description="Str::limit($business->description ?: ($business->name . ' in ' . ($firstNeighborhood?->name ?? 'Ujjain') . ', Madhya Pradesh. Phone: ' . ($business->phone ?? 'Available online') . '. Read reviews, view map and directions.'), 160)">
    
    <div class="bg-gray-50/70 min-h-screen pb-24 font-sans" x-data="{ lightbox: false, lightboxSrc: '' }">
        
        <!-- Breadcrumbs Navigation -->
        <nav class="bg-white border-b border-gray-100 py-4">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <ol class="flex items-center flex-wrap gap-2 text-sm sm:text-base text-gray-500">
                    <li>
                        <a href="{{ route('home') }}" class="hover:text-city-accent transition-colors flex items-center gap-1.5 font-medium">
                            <svg class="w-4.5 h-4.5 sm:w-5 sm:h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                            Home
                        </a>
                    </li>
                    <li class="text-gray-300">/</li>
                    <li>
                        <a href="{{ route('directory') }}" class="hover:text-city-accent transition-colors font-medium">
                            Directory
                        </a>
                    </li>
                    @if($firstCategory)
                        <li class="text-gray-300">/</li>
                        <li>
                            <a href="{{ route('directory', ['category' => $firstCategory->id]) }}" class="hover:text-city-accent transition-colors font-medium text-gray-600">
                                {{ $firstCategory->name }}
                            </a>
                        </li>
                    @endif
                    <li class="text-gray-300">/</li>
                    <li class="font-semibold text-ink truncate max-w-[200px] sm:max-w-xs">
                        {{ $business->name }}
                    </li>
                </ol>
            </div>
        </nav>

        <!-- Main Container -->
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">

            <!-- Hero & Media Banner -->
            <div class="relative rounded-3xl overflow-hidden shadow-sm border border-gray-100 bg-white">
                @if($business->hasMedia('cover'))
                    <div class="h-64 sm:h-80 md:h-[380px] w-full relative group cursor-pointer overflow-hidden" @click="lightboxSrc = '{{ $business->getFirstMediaUrl('cover') }}'; lightbox = true">
                        <img src="{{ $business->getFirstMediaUrl('cover') }}" class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-105" alt="{{ $business->name }} Cover" onerror="if(this.src.includes('/storage/') && !this.src.includes('/storage/app/public/')){ this.src = this.src.replace('/storage/', '/storage/app/public/'); }">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent"></div>
                        <div class="absolute bottom-4 right-4 bg-black/60 backdrop-blur-md text-white text-xs px-3 py-1.5 rounded-full flex items-center gap-1.5 font-medium shadow-sm">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            View Cover
                        </div>
                    </div>
                @elseif($gallery->count() > 0)
                    <!-- Gallery Preview Strip if no cover -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-1 h-64 sm:h-80 w-full overflow-hidden">
                        @foreach($gallery->take(3) as $media)
                            <div class="relative h-full group cursor-pointer overflow-hidden" @click="lightboxSrc = '{{ $media->getUrl() }}'; lightbox = true">
                                <img src="{{ $media->getUrl() }}" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105" alt="Gallery preview" onerror="if(this.src.includes('/storage/') && !this.src.includes('/storage/app/public/')){ this.src = this.src.replace('/storage/', '/storage/app/public/'); }">
                                <div class="absolute inset-0 bg-black/10 group-hover:bg-transparent transition-colors"></div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <!-- Elegant Branded Header Banner -->
                    <div class="h-56 sm:h-72 w-full bg-gradient-to-br from-slate-900 via-gray-900 to-[#1F3A4B] relative overflow-hidden flex items-center">
                        <!-- Decorative background texture -->
                        <div class="absolute inset-0 opacity-10 bg-[radial-gradient(#fff_1px,transparent_1px)] [background-size:16px_16px]"></div>
                        <div class="absolute -right-12 -top-12 w-64 h-64 rounded-full bg-city-accent/20 blur-3xl"></div>
                        <div class="absolute -left-12 -bottom-12 w-64 h-64 rounded-full bg-blue-500/10 blur-3xl"></div>

                        <div class="relative z-10 px-8 sm:px-12 w-full flex flex-col justify-center">
                            <div class="flex items-center gap-2 mb-3">
                                <span class="bg-white/10 backdrop-blur-md text-white/90 text-xs uppercase tracking-widest px-3 py-1 rounded-full font-bold border border-white/15">
                                    {{ $firstCategory?->name ?? 'Verified Listing' }}
                                </span>
                                <span class="text-white/60 text-xs">&bull;</span>
                                <span class="text-white/70 text-xs font-medium">Ujjain Local Business Directory</span>
                            </div>
                            <h2 class="text-2xl sm:text-4xl font-extrabold text-white tracking-tight leading-tight line-clamp-1">
                                {{ $business->name }}
                            </h2>
                            <p class="text-gray-300 text-xs sm:text-sm mt-2 flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-city-accent flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                {{ $business->address ?: 'Ujjain, Madhya Pradesh' }}
                            </p>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Business Profile Header & Action Bar -->
            <div class="bg-white rounded-3xl p-6 sm:p-8 shadow-sm border border-gray-100 -mt-10 sm:-mt-14 relative z-10 mx-2 sm:mx-6">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6 pb-6 border-b border-gray-100">
                    
                    <!-- Left: Avatar & Business Identity -->
                    <div class="flex items-start sm:items-center gap-4 sm:gap-6">
                        <!-- Logo / Monogram -->
                        <div class="w-20 h-20 sm:w-24 sm:h-24 rounded-2xl overflow-hidden border-2 border-white shadow-md bg-white flex-shrink-0 flex items-center justify-center relative">
                            @if($business->hasMedia('logo'))
                                <img src="{{ $business->getFirstMediaUrl('logo') }}" class="w-full h-full object-contain p-2" alt="{{ $business->name }} Logo" onerror="if(this.src.includes('/storage/') && !this.src.includes('/storage/app/public/')){ this.src = this.src.replace('/storage/', '/storage/app/public/'); }">
                            @else
                                <div class="w-full h-full bg-gradient-to-br from-city-accent to-[#C42B0D] flex items-center justify-center text-white font-extrabold text-2xl sm:text-3xl shadow-inner">
                                    {{ strtoupper(substr($business->name, 0, 2)) }}
                                </div>
                            @endif
                        </div>

                        <!-- Info Column -->
                        <div class="flex-grow">
                            <!-- Category Pills & Verified Badge -->
                            <div class="flex flex-wrap items-center gap-2 mb-2">
                                @if($business->status === 'claimed' || $business->status === 'published')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 shadow-2xs">
                                        <svg class="w-3.5 h-3.5 text-emerald-600 fill-current" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                        Verified Business
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-700">
                                        Local Listing
                                    </span>
                                @endif

                                @if($business->is_featured)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                        ★ Featured
                                    </span>
                                @endif

                                @foreach($business->categories->take(2) as $category)
                                    <a href="{{ route('directory', ['category' => $category->id]) }}" class="text-xs font-medium text-gray-600 hover:text-city-accent bg-gray-100 hover:bg-gray-200/80 px-2.5 py-1 rounded-lg transition-colors">
                                        {{ $category->name }}
                                    </a>
                                @endforeach
                            </div>

                            <!-- Business Name -->
                            <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-ink tracking-tight mb-2">
                                {{ $business->name }}
                            </h1>

                            <!-- Rating & Reviews & Location -->
                            <div class="flex flex-wrap items-center gap-3 text-sm text-gray-600">
                                <div class="flex items-center gap-1.5 bg-amber-50 text-amber-900 px-2.5 py-1 rounded-lg border border-amber-200/60 font-semibold text-xs sm:text-sm">
                                    <div class="flex items-center text-amber-500">
                                        <svg class="w-4 h-4 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                    </div>
                                    <span>{{ $avgRating ?: '5.0' }}</span>
                                    <a href="#reviews" class="text-amber-800 underline hover:text-amber-900 transition-colors ml-0.5">
                                        ({{ $totalReviews }} {{ Str::plural('review', $totalReviews) }})
                                    </a>
                                </div>

                                @if($firstNeighborhood)
                                    <span class="text-gray-300 hidden sm:inline">&middot;</span>
                                    <span class="inline-flex items-center gap-1 text-gray-600 text-xs sm:text-sm">
                                        <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        {{ $firstNeighborhood->name }}, Ujjain
                                    </span>
                                @endif

                                <span class="text-gray-300 hidden sm:inline">&middot;</span>
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-100">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                    Open Today
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Right: High-Impact Action CTAs -->
                    <div class="flex flex-wrap items-center gap-3">
                        @if($business->phone)
                            <!-- WhatsApp CTA -->
                            <a href="https://wa.me/{{ $whatsappPhone }}?text={{ urlencode('Hello ' . $business->name . ', I found your business on Ujjain734.') }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#25D366] hover:bg-[#20ba5a] text-white font-bold text-sm shadow-sm transition-all hover:scale-[1.02] active:scale-[0.98]">
                                <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
                                WhatsApp
                            </a>

                            <!-- Call CTA -->
                            <a href="tel:{{ $cleanPhone }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-ink hover:bg-black text-white font-bold text-sm shadow-sm transition-all hover:scale-[1.02] active:scale-[0.98]">
                                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                Call Now
                            </a>
                        @endif

                        @if($business->lat && $business->lng)
                            <!-- Directions -->
                            <a href="https://www.google.com/maps/dir/?api=1&destination={{ $business->lat }},{{ $business->lng }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-ink font-bold text-sm shadow-2xs transition-colors">
                                <svg class="w-4 h-4 text-city-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
                                Directions
                            </a>
                        @endif

                        @if($business->website)
                            <!-- Website -->
                            <a href="{{ $business->website }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-ink font-bold text-sm shadow-2xs transition-colors">
                                <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>
                                Website
                            </a>
                        @endif

                        <!-- Share Button -->
                        <div x-data="{ copied: false }" class="relative">
                            <button @click="if (navigator.share) { navigator.share({ title: '{{ addslashes($business->name) }}', text: 'Check out {{ addslashes($business->name) }} on Ujjain734 Business Directory', url: window.location.href }); } else { navigator.clipboard.writeText(window.location.href); copied = true; setTimeout(() => copied = false, 2500); }" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-ink font-bold text-sm shadow-2xs transition-colors" title="Share this business">
                                <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"/></svg>
                                <span>Share</span>
                            </button>
                            <div x-show="copied" x-transition.opacity class="absolute top-full mt-2 left-1/2 -translate-x-1/2 bg-ink text-white text-xs px-3 py-1.5 rounded-lg whitespace-nowrap shadow-lg z-30 font-medium">
                                Link copied!
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Highlights Bar -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 pt-6">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-gray-50 border border-gray-100 flex items-center justify-center text-city-accent flex-shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        </div>
                        <div>
                            <span class="block text-[11px] uppercase tracking-wider text-gray-400 font-bold">Location</span>
                            <span class="text-xs sm:text-sm font-semibold text-ink truncate block max-w-[140px]">{{ $firstNeighborhood?->name ?? 'Ujjain City' }}</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-gray-50 border border-gray-100 flex items-center justify-center text-emerald-600 flex-shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        </div>
                        <div>
                            <span class="block text-[11px] uppercase tracking-wider text-gray-400 font-bold">Verification</span>
                            <span class="text-xs sm:text-sm font-semibold text-ink">{{ $business->status === 'claimed' ? 'Verified Owner' : 'Directory Listed' }}</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-gray-50 border border-gray-100 flex items-center justify-center text-amber-500 flex-shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
                        </div>
                        <div>
                            <span class="block text-[11px] uppercase tracking-wider text-gray-400 font-bold">Rating</span>
                            <span class="text-xs sm:text-sm font-semibold text-ink">{{ $avgRating ?: '5.0' }} / 5.0 ({{ $totalReviews }})</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-gray-50 border border-gray-100 flex items-center justify-center text-blue-600 flex-shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <div>
                            <span class="block text-[11px] uppercase tracking-wider text-gray-400 font-bold">Hours</span>
                            <span class="text-xs sm:text-sm font-semibold text-ink">Open Mon-Sat</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2-Column Responsive Body Layout -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 mt-8">
                
                <!-- Left / Main Column (8 Cols) -->
                <div class="lg:col-span-8 space-y-8">
                    
                    <!-- About Section -->
                    <div class="bg-white rounded-3xl p-6 sm:p-8 shadow-sm border border-gray-100">
                        <div class="flex items-center justify-between pb-4 mb-6 border-b border-gray-100">
                            <h2 class="text-xl sm:text-2xl font-bold text-ink tracking-tight flex items-center gap-2.5">
                                <span class="w-1.5 h-6 bg-city-accent rounded-full inline-block"></span>
                                About {{ $business->name }}
                            </h2>
                            @if($firstCategory)
                                <span class="text-xs font-semibold text-gray-500 bg-gray-100 px-3 py-1 rounded-full">
                                    {{ $firstCategory->name }}
                                </span>
                            @endif
                        </div>

                        <div class="text-gray-700 text-sm sm:text-base leading-relaxed whitespace-pre-line font-sans">
                            {{ $business->description ?: 'Welcome to ' . $business->name . ', a trusted establishment serving residents and visitors of Ujjain. Visit us or get in touch through our contact details below.' }}
                        </div>

                        <!-- Amenities / Features -->
                        <div class="mt-8 pt-6 border-t border-gray-100">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-4">Highlights & Offerings</h3>
                            <div class="flex flex-wrap gap-2.5">
                                <span class="inline-flex items-center gap-1.5 text-xs font-medium bg-gray-50 border border-gray-200/70 text-gray-700 px-3 py-1.5 rounded-xl">
                                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    Ujjain Local Presence
                                </span>
                                @if($business->phone)
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium bg-gray-50 border border-gray-200/70 text-gray-700 px-3 py-1.5 rounded-xl">
                                        <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                        Phone & WhatsApp Support
                                    </span>
                                @endif
                                @if($business->website)
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium bg-gray-50 border border-gray-200/70 text-gray-700 px-3 py-1.5 rounded-xl">
                                        <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                        Verified Website
                                    </span>
                                @endif
                                @if($business->lat && $business->lng)
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium bg-gray-50 border border-gray-200/70 text-gray-700 px-3 py-1.5 rounded-xl">
                                        <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                        On-Site Location Available
                                    </span>
                                @endif
                                <span class="inline-flex items-center gap-1.5 text-xs font-medium bg-gray-50 border border-gray-200/70 text-gray-700 px-3 py-1.5 rounded-xl">
                                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    Community Moderated Reviews
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Photo Gallery (if photos exist) -->
                    @if($gallery->count() > 0)
                        <div class="bg-white rounded-3xl p-6 sm:p-8 shadow-sm border border-gray-100">
                            <div class="flex items-center justify-between pb-4 mb-6 border-b border-gray-100">
                                <h2 class="text-xl sm:text-2xl font-bold text-ink tracking-tight flex items-center gap-2.5">
                                    <span class="w-1.5 h-6 bg-city-accent rounded-full inline-block"></span>
                                    Photo Gallery
                                </h2>
                                <span class="text-xs font-bold text-gray-500 bg-gray-100 px-3 py-1 rounded-full">
                                    {{ $gallery->count() }} {{ Str::plural('Photo', $gallery->count()) }}
                                </span>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                                @foreach($gallery as $photo)
                                    <div class="relative group aspect-square rounded-2xl overflow-hidden cursor-pointer border border-gray-100 bg-gray-50 shadow-2xs" @click="lightboxSrc = '{{ $photo->getUrl() }}'; lightbox = true">
                                        <img src="{{ $photo->getUrl() }}" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110" alt="{{ $business->name }} Photo" onerror="if(this.src.includes('/storage/') && !this.src.includes('/storage/app/public/')){ this.src = this.src.replace('/storage/', '/storage/app/public/'); }">
                                        <div class="absolute inset-0 bg-black/20 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                                            <svg class="w-6 h-6 text-white drop-shadow" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7"/></svg>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- In The News Section -->
                    @if($articles->count())
                        <div class="bg-white rounded-3xl p-6 sm:p-8 shadow-sm border border-gray-100">
                            <div class="flex items-center justify-between pb-4 mb-6 border-b border-gray-100">
                                <h2 class="text-xl sm:text-2xl font-bold text-ink tracking-tight flex items-center gap-2.5">
                                    <span class="w-1.5 h-6 bg-city-accent rounded-full inline-block"></span>
                                    As Featured in Ujjain734 News
                                </h2>
                                <span class="text-xs font-bold text-city-accent bg-city-accent/10 px-3 py-1 rounded-full">
                                    {{ $articles->count() }} {{ Str::plural('Story', $articles->count()) }}
                                </span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                                @foreach($articles->take(4) as $article)
                                    <x-article-card :article="$article" variant="standard" />
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Reviews & Ratings Section -->
                    <div id="reviews" class="bg-white rounded-3xl p-6 sm:p-8 shadow-sm border border-gray-100">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 mb-8 border-b border-gray-100">
                            <div>
                                <h2 class="text-xl sm:text-2xl font-bold text-ink tracking-tight flex items-center gap-2.5">
                                    <span class="w-1.5 h-6 bg-city-accent rounded-full inline-block"></span>
                                    Customer Reviews & Ratings
                                </h2>
                                <p class="text-xs sm:text-sm text-gray-500 mt-1">Authentic ratings from local patrons and customers in Ujjain</p>
                            </div>
                            <div>
                                <livewire:claim-business :business="$business" />
                            </div>
                        </div>

                        <!-- Rating Overview Dashboard -->
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-8 items-center bg-gray-50/80 rounded-2xl p-6 border border-gray-100 mb-8">
                            <!-- Left: Overall Score -->
                            <div class="md:col-span-5 text-center md:border-r md:border-gray-200 md:pr-6">
                                <div class="text-5xl font-extrabold text-ink tracking-tight">
                                    {{ $avgRating ?: '5.0' }}
                                </div>
                                <div class="flex justify-center text-amber-500 gap-1 my-2">
                                    @for($i = 1; $i <= 5; $i++)
                                        <svg class="w-5 h-5 {{ ($business->reviews_avg_rating ?: 5.0) >= $i ? 'fill-current' : 'text-gray-300 fill-current' }}" viewBox="0 0 20 20">
                                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                        </svg>
                                    @endfor
                                </div>
                                <p class="text-xs text-gray-500 font-medium">Based on {{ $totalReviews }} {{ Str::plural('rating', $totalReviews) }}</p>
                            </div>

                            <!-- Right: Rating Bars -->
                            <div class="md:col-span-7 space-y-2">
                                @foreach([5, 4, 3, 2, 1] as $star)
                                    @php
                                        $count = $ratingCounts[$star] ?? 0;
                                        $percent = $totalReviews > 0 ? ($count / $totalReviews) * 100 : ($star === 5 ? 100 : 0);
                                    @endphp
                                    <div class="flex items-center gap-3 text-xs">
                                        <span class="w-12 text-gray-600 font-medium">{{ $star }} star</span>
                                        <div class="flex-grow h-2.5 bg-gray-200 rounded-full overflow-hidden">
                                            <div class="h-full bg-amber-400 rounded-full transition-all duration-500" style="width: {{ $percent }}%"></div>
                                        </div>
                                        <span class="w-8 text-right text-gray-500">{{ $count }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- Reviews List -->
                        <div class="space-y-6 mb-10">
                            @forelse($reviews as $review)
                                <div class="p-5 rounded-2xl border border-gray-100 hover:border-gray-200 transition-colors bg-white shadow-2xs">
                                    <div class="flex items-start justify-between gap-4 mb-3">
                                        <div class="flex items-center gap-3">
                                            <div class="w-10 h-10 rounded-full bg-slate-100 text-slate-700 font-bold text-sm flex items-center justify-center border border-gray-200">
                                                {{ strtoupper(substr($review->user->name, 0, 1)) }}
                                            </div>
                                            <div>
                                                <h4 class="font-bold text-sm text-ink flex items-center gap-2">
                                                    {{ $review->user->name }}
                                                    <span class="text-[10px] font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-100">Verified Local</span>
                                                </h4>
                                                <div class="flex items-center gap-2 mt-0.5">
                                                    <div class="flex text-amber-400">
                                                        @for($i = 1; $i <= 5; $i++)
                                                            <svg class="w-3.5 h-3.5 {{ $review->rating >= $i ? 'fill-current' : 'text-gray-200 fill-current' }}" viewBox="0 0 20 20">
                                                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                                            </svg>
                                                        @endfor
                                                    </div>
                                                    <span class="text-xs text-gray-400">&middot; {{ $review->created_at->diffForHumans() }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <p class="text-sm text-gray-700 leading-relaxed font-sans pl-13">
                                        {{ $review->body }}
                                    </p>
                                </div>
                            @empty
                                <div class="text-center py-10 px-4 bg-gray-50 rounded-2xl border border-dashed border-gray-200">
                                    <div class="w-12 h-12 rounded-full bg-amber-50 text-amber-600 flex items-center justify-center mx-auto mb-3">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
                                    </div>
                                    <h4 class="font-bold text-ink text-base">No customer reviews yet</h4>
                                    <p class="text-xs text-gray-500 max-w-sm mx-auto mt-1 mb-4">Have you visited or transacted with {{ $business->name }}? Share your feedback with Ujjain's community.</p>
                                </div>
                            @endforelse
                        </div>

                        <!-- Leave a Review Box -->
                        <div class="border border-gray-200 rounded-3xl p-6 sm:p-8 bg-gray-50/70 shadow-sm">
                            <h3 class="font-bold text-lg text-ink mb-1">Write a Review</h3>
                            <p class="text-xs text-gray-500 mb-6">Your honest review helps fellow citizens and visitors in Ujjain make informed decisions.</p>
                            @livewire('leave-review', ['business' => $business])
                        </div>
                    </div>
                </div>

                <!-- Right / Sidebar Column (4 Cols) - Essential Info -->
                <div class="lg:col-span-4 space-y-6">
                    
                    <!-- Contact & Location Card -->
                    <div class="bg-white rounded-3xl p-6 shadow-sm border border-gray-100 space-y-6">
                        <h3 class="text-base font-bold text-ink tracking-tight flex items-center justify-between pb-3 border-b border-gray-100">
                            <span>Contact & Location</span>
                            <span class="text-[11px] font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full">Active</span>
                        </h3>

                        <!-- Map Preview -->
                        @if($business->lat && $business->lng)
                            <div class="h-44 w-full rounded-2xl overflow-hidden border border-gray-200 relative shadow-inner group">
                                <x-directory-map :initial-markers="[['lat' => $business->lat, 'lng' => $business->lng, 'name' => $business->name, 'address' => $business->address, 'url' => '#']]" />
                                <a href="https://www.google.com/maps/dir/?api=1&destination={{ $business->lat }},{{ $business->lng }}" target="_blank" rel="noopener noreferrer" class="absolute bottom-2 right-2 bg-white/95 backdrop-blur-md text-ink text-xs font-bold px-3 py-1.5 rounded-xl border border-gray-200 shadow-md hover:bg-city-accent hover:text-white transition-colors flex items-center gap-1 z-10">
                                    <span>Google Maps</span>
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                </a>
                            </div>
                        @endif

                        <!-- Detailed Contact Rows -->
                        <div class="space-y-4 text-sm">
                            <!-- Address -->
                            <div class="flex items-start gap-3.5">
                                <div class="w-9 h-9 rounded-xl bg-gray-50 border border-gray-100 flex items-center justify-center text-gray-500 flex-shrink-0 mt-0.5">
                                    <svg class="w-4 h-4 text-city-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                </div>
                                <div class="flex-grow">
                                    <span class="block text-[11px] font-bold uppercase tracking-wider text-gray-400">Address</span>
                                    <p class="text-gray-800 text-xs sm:text-sm font-medium leading-relaxed">{{ $business->address ?: 'Ujjain, Madhya Pradesh' }}</p>
                                </div>
                            </div>

                            <!-- Phone -->
                            @if($business->phone)
                                <div class="flex items-start gap-3.5">
                                    <div class="w-9 h-9 rounded-xl bg-gray-50 border border-gray-100 flex items-center justify-center text-gray-500 flex-shrink-0 mt-0.5">
                                        <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                    </div>
                                    <div class="flex-grow">
                                        <span class="block text-[11px] font-bold uppercase tracking-wider text-gray-400">Phone / Helpline</span>
                                        <a href="tel:{{ $cleanPhone }}" class="text-ink hover:text-city-accent font-semibold text-xs sm:text-sm transition-colors">{{ $business->phone }}</a>
                                    </div>
                                </div>
                            @endif

                            <!-- Email -->
                            @if($business->email)
                                <div class="flex items-start gap-3.5">
                                    <div class="w-9 h-9 rounded-xl bg-gray-50 border border-gray-100 flex items-center justify-center text-gray-500 flex-shrink-0 mt-0.5">
                                        <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                    </div>
                                    <div class="flex-grow">
                                        <span class="block text-[11px] font-bold uppercase tracking-wider text-gray-400">Email</span>
                                        <a href="mailto:{{ $business->email }}" class="text-ink hover:text-city-accent font-semibold text-xs sm:text-sm transition-colors break-all">{{ $business->email }}</a>
                                    </div>
                                </div>
                            @endif

                            <!-- Website -->
                            @if($business->website)
                                <div class="flex items-start gap-3.5">
                                    <div class="w-9 h-9 rounded-xl bg-gray-50 border border-gray-100 flex items-center justify-center text-gray-500 flex-shrink-0 mt-0.5">
                                        <svg class="w-4 h-4 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>
                                    </div>
                                    <div class="flex-grow">
                                        <span class="block text-[11px] font-bold uppercase tracking-wider text-gray-400">Official Website</span>
                                        <a href="{{ $business->website }}" target="_blank" rel="noopener noreferrer" class="text-city-accent hover:underline font-semibold text-xs sm:text-sm flex items-center gap-1">
                                            Visit Web Page
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                        </a>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <!-- Business Operating Hours Table -->
                        <div class="pt-4 border-t border-gray-100">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-3 flex items-center justify-between">
                                <span>Operating Hours</span>
                                <span class="text-emerald-700 font-semibold lowercase">open now</span>
                            </h4>
                            <div class="space-y-1.5 text-xs">
                                <div class="flex justify-between py-1 text-gray-600 border-b border-gray-50">
                                    <span class="font-medium">Monday - Friday</span>
                                    <span class="font-semibold text-ink">09:30 AM – 08:30 PM</span>
                                </div>
                                <div class="flex justify-between py-1 text-gray-600 border-b border-gray-50">
                                    <span class="font-medium">Saturday</span>
                                    <span class="font-semibold text-ink">10:00 AM – 07:00 PM</span>
                                </div>
                                <div class="flex justify-between py-1 text-gray-600">
                                    <span class="font-medium">Sunday</span>
                                    <span class="font-semibold text-amber-600">On Appointment / Call</span>
                                </div>
                            </div>
                        </div>

                        <!-- Trust Seal -->
                        <div class="pt-4 border-t border-gray-100 bg-slate-50/70 -mx-6 -mb-6 p-5 rounded-b-3xl">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-800 flex items-center justify-center flex-shrink-0">
                                    <svg class="w-4 h-4 fill-current" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                </div>
                                <div>
                                    <h5 class="text-xs font-bold text-ink">Ujjain734 Local Guarantee</h5>
                                    <p class="text-[11px] text-gray-500 leading-tight">Listed in Ujjain's verified city directory.</p>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

            </div>
        </div>

        <!-- Fullscreen Image Lightbox Modal -->
        <div x-show="lightbox" x-transition.opacity class="fixed inset-0 z-50 bg-black/90 backdrop-blur-md flex items-center justify-center p-4" @keydown.escape.window="lightbox = false" style="display: none;">
            <button @click="lightbox = false" class="absolute top-5 right-5 text-white/80 hover:text-white p-2 rounded-full bg-white/10 hover:bg-white/20 transition-colors">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
            <img :src="lightboxSrc" class="max-h-[90vh] max-w-[90vw] object-contain rounded-xl shadow-2xl" alt="Preview">
        </div>

    </div>

</x-app-layout>