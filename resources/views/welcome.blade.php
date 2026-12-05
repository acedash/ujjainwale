<x-app-layout>
    <!-- Breaking News Ticker (Top Hero Elements) -->
    @livewire('news-ticker')

    <!-- Hero Carousel Section -->
    @if($heroItems->isNotEmpty())
        @php 
            $carouselItems = $heroItems->take(6); 
            $carouselCount = $carouselItems->count();
        @endphp
        <style>
            .hero-carousel-box {
                min-height: 560px;
                height: 560px;
                background-color: #0B132B;
            }
            @media (min-width: 768px) {
                .hero-carousel-box {
                    min-height: 480px;
                    height: 480px;
                }
            }
            @media (min-width: 1024px) {
                .hero-carousel-box {
                    min-height: 520px;
                    height: 520px;
                }
            }
        </style>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 md:px-10 mt-4 md:mt-6 mb-8 md:mb-12">
            <div x-data="{ 
                    activeSlide: 1,
                    totalSlides: {{ $carouselCount }},
                    autoPlay() {
                        setInterval(() => {
                            this.activeSlide = this.activeSlide === this.totalSlides ? 1 : this.activeSlide + 1;
                        }, 6000);
                    }
                 }" 
                 x-init="autoPlay()"
                 class="hero-carousel-box relative w-full overflow-hidden rounded-3xl shadow-2xl group border border-slate-800/80"
                 style="background-color: #0B132B;">
                
                <!-- Slides -->
                <div class="w-full h-full relative">
                    @foreach($carouselItems as $index => $article)
                        <div x-show="activeSlide === {{ $index + 1 }}"
                             x-transition:enter="transition ease-out duration-300"
                             x-transition:enter-start="opacity-0"
                             x-transition:enter-end="opacity-100"
                             x-transition:leave="transition ease-in duration-75"
                             x-transition:leave-start="opacity-100"
                             x-transition:leave-end="opacity-0"
                             class="absolute inset-0 w-full h-full bg-slate-950 z-10"
                             style="display: {{ $index === 0 ? 'block' : 'none' }};">
                            <x-article-card :article="$article" variant="hero-split" :eager="$index === 0" />
                        </div>
                    @endforeach
                </div>

                @if($carouselCount > 1)
                    <!-- Bottom Carousel Navigation Bar (Positioned on Image, Never Overlaps Read Button) -->
                    <div class="absolute top-44 sm:top-52 md:top-auto md:bottom-6 right-4 sm:right-6 md:right-8 lg:right-10 flex items-center gap-2 sm:gap-3 z-20 bg-black/60 hover:bg-black/80 backdrop-blur-md px-3 sm:px-4 py-1.5 sm:py-2 rounded-full border border-white/20 shadow-2xl transition-all">
                        <!-- Previous Slide Arrow -->
                        <button @click="activeSlide = activeSlide === 1 ? totalSlides : activeSlide - 1" 
                                aria-label="Previous Slide"
                                class="w-7 h-7 sm:w-8 sm:h-8 flex items-center justify-center rounded-full bg-white/15 hover:bg-[#FE3813] hover:text-white text-white transition-all shadow-sm">
                            <svg class="w-4 h-4 sm:w-4.5 sm:h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"></path></svg>
                        </button>

                        <!-- Slide Indicators -->
                        <div class="flex items-center gap-1.5 sm:gap-2 px-1">
                            @for($i = 1; $i <= $carouselCount; $i++)
                                <button @click="activeSlide = {{ $i }}" 
                                        aria-label="Go to slide {{ $i }}"
                                        :class="{'w-6 sm:w-8 bg-[#FE3813]': activeSlide === {{ $i }}, 'w-2 bg-white/40 hover:bg-white/70': activeSlide !== {{ $i }}}"
                                        class="h-2 rounded-full transition-all duration-300"></button>
                            @endfor
                        </div>

                        <!-- Next Slide Arrow -->
                        <button @click="activeSlide = activeSlide === totalSlides ? 1 : activeSlide + 1" 
                                aria-label="Next Slide"
                                class="w-7 h-7 sm:w-8 sm:h-8 flex items-center justify-center rounded-full bg-white/15 hover:bg-[#FE3813] hover:text-white text-white transition-all shadow-sm">
                            <svg class="w-4 h-4 sm:w-4.5 sm:h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path></svg>
                        </button>
                    </div>
                @endif
            </div>
        </div>
    @endif

    @php
        $billboardAds = isset($advertisements) ? ($advertisements->get('billboard') ?? collect()) : collect();
        $leftAd = isset($advertisements) ? $advertisements->get('left_rail')?->first() : null;
        $rightAd = isset($advertisements) ? $advertisements->get('right_rail')?->first() : null;
        $sponsorCards = isset($advertisements) ? ($advertisements->get('sponsor_card') ?? collect()) : collect();
        $inFeedAd = isset($advertisements) ? $advertisements->get('in_feed')?->first() : null;
    @endphp

    <!-- Main 3-Column Responsive Layout (Left Rail + Main Content + Right Rail) -->
    <div class="max-w-[1680px] mx-auto px-4 sm:px-6 lg:px-8 pb-24 flex items-start gap-5 xl:gap-7">

        <!-- Left Skyscraper Ad Rail (Visible on all Desktop/Laptop widths >= 1024px) -->
        <x-side-rail-ads :ad="$leftAd" side="left" />

        <!-- Center Content Column -->
        <div class="flex-1 min-w-0 max-w-7xl mx-auto space-y-16">

        <!-- ============================================== -->
        <!-- 1. ADVERTISEMENT SECTION (विज्ञापन)           -->
        <!-- ============================================== -->

        <section aria-label="Advertisement" class="w-full">
            <div class="flex flex-col items-center justify-center">
                <span class="text-[10px] text-gray-400 uppercase tracking-widest font-sans font-bold mb-2 flex items-center gap-1.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#FE3813]"></span>
                    Sponsored Advertisements &middot; प्रमुख प्रायोजक एवं विज्ञापन
                </span>

                <div class="w-full space-y-6">
                    <!-- Main Billboard Ad (Full-Width Banner or Carousel) -->
                    @if($billboardAds->isNotEmpty())
                        @if($billboardAds->count() > 1)
                            {{-- Multi-Banner Carousel --}}
                            <div x-data="{
                                activeSlide: 0,
                                totalSlides: {{ $billboardAds->count() }},
                                timer: null,
                                start() {
                                    this.timer = setInterval(() => {
                                        this.activeSlide = (this.activeSlide + 1) % this.totalSlides;
                                    }, 6000);
                                },
                                stop() {
                                    if (this.timer) clearInterval(this.timer);
                                }
                            }" 
                            x-init="start()" 
                            @mouseenter="stop()" 
                            @mouseleave="start()" 
                            class="relative w-full overflow-hidden rounded-2xl group/ad">
                                <div class="relative w-full">
                                    @foreach($billboardAds as $index => $billboardAd)
                                        @php
                                            $bImg = $billboardAd->getBannerImageUrl();
                                        @endphp
                                        <div x-show="activeSlide === {{ $index }}"
                                             x-transition:enter="transition ease-out duration-500"
                                             x-transition:enter-start="opacity-0 translate-x-4"
                                             x-transition:enter-end="opacity-100 translate-x-0"
                                             x-transition:leave="transition ease-in duration-300"
                                             x-transition:leave-start="opacity-100"
                                             x-transition:leave-end="opacity-0"
                                             class="w-full">
                                            @if($billboardAd->ad_code)
                                                <div class="w-full bg-white rounded-2xl p-4 border border-gray-200 shadow-sm overflow-hidden flex justify-center">
                                                    {!! $billboardAd->ad_code !!}
                                                </div>
                                            @elseif($bImg)
                                                {{-- Big Full Banner Image --}}
                                                <div class="relative w-full rounded-2xl overflow-hidden shadow-md border border-gray-200/90 bg-stone-950 group">
                                                    <a href="{{ $billboardAd->cta_url ?: route('directory.register') }}" 
                                                       {{ $billboardAd->cta_url ? 'target="_blank" rel="noopener noreferrer"' : '' }} 
                                                       class="block w-full">
                                                        <img src="{{ $bImg }}" 
                                                             alt="{{ $billboardAd->title }}" 
                                                             onerror="if(!this.src.includes('/public/')){ this.src = this.src.replace('/images/', '/public/images/'); }"
                                                             class="w-full h-auto max-h-[280px] sm:max-h-[320px] md:max-h-[380px] object-cover md:object-contain mx-auto group-hover:opacity-95 transition-all duration-300" 
                                                             loading="lazy" 
                                                             referrerpolicy="no-referrer">
                                                    </a>
                                                    <span class="absolute top-3 right-3 bg-black/75 backdrop-blur-xs text-white text-[10px] font-sans font-bold px-2.5 py-0.5 rounded-full uppercase tracking-wider z-10 border border-white/20">
                                                        {{ $billboardAd->badge_text ?: 'Ad · विज्ञापन' }}
                                                    </span>
                                                </div>
                                            @else
                                                {{-- Styled Text Billboard Card --}}
                                                <div class="w-full bg-gradient-to-r from-stone-900 via-neutral-900 to-stone-950 text-white border border-red-500/30 rounded-2xl p-6 md:p-8 shadow-xl flex flex-col lg:flex-row items-center justify-between gap-6 relative overflow-hidden group">
                                                    <div class="absolute -right-10 -top-10 w-48 h-48 bg-red-500/10 rounded-full blur-3xl pointer-events-none"></div>
                                                    <div class="absolute top-3 right-4">
                                                        <span class="text-[9px] font-sans font-bold uppercase tracking-widest bg-red-500/20 text-red-300 border border-red-500/30 px-2 py-0.5 rounded">
                                                            {{ $billboardAd->badge_text ?: 'Ad · विज्ञापन' }}
                                                        </span>
                                                    </div>

                                                    <div class="flex items-center gap-5 z-10 w-full lg:w-auto">
                                                        @if($billboardAd->icon)
                                                            <div class="w-16 h-16 md:w-20 md:h-20 rounded-2xl bg-gradient-to-br from-[#FE3813] to-red-700 flex items-center justify-center text-3xl md:text-4xl shadow-lg shrink-0 border border-red-400">
                                                                {{ $billboardAd->icon }}
                                                            </div>
                                                        @endif

                                                        <div class="space-y-1">
                                                            @if($billboardAd->subtitle)
                                                                <div class="flex items-center gap-2 flex-wrap">
                                                                    <span class="bg-[#FE3813] text-white text-[10px] font-sans font-black uppercase px-2 py-0.5 rounded tracking-wider">
                                                                        {{ $billboardAd->subtitle }}
                                                                    </span>
                                                                </div>
                                                            @endif
                                                            <h3 class="font-display font-black text-xl md:text-2xl text-white tracking-tight">
                                                                {{ $billboardAd->title }}
                                                            </h3>
                                                            @if($billboardAd->description)
                                                                <p class="font-sans text-xs md:text-sm text-gray-300 max-w-xl font-light">
                                                                    {{ $billboardAd->description }}
                                                                </p>
                                                            @endif
                                                        </div>
                                                    </div>

                                                    <div class="flex flex-col sm:flex-row items-center gap-3 shrink-0 z-10 w-full lg:w-auto justify-end">
                                                        @if($billboardAd->phone)
                                                            <div class="text-right hidden sm:block pr-2">
                                                                <span class="text-[10px] text-gray-400 uppercase tracking-widest block font-sans">Helpline &amp; Booking</span>
                                                                <span class="text-base font-bold text-red-400 font-mono tracking-tight">{{ $billboardAd->phone }}</span>
                                                            </div>
                                                        @endif
                                                        @if($billboardAd->cta_url && $billboardAd->cta_text)
                                                            <a href="{{ $billboardAd->cta_url }}" class="w-full sm:w-auto text-center bg-[#FE3813] hover:bg-[#E02E0D] text-white font-black px-6 py-3 rounded-full shadow-md shadow-red-500/25 transition-all text-xs tracking-wider uppercase font-sans hover:scale-105">
                                                                {{ $billboardAd->cta_text }} &rarr;
                                                            </a>
                                                        @endif
                                                        <a href="{{ route('directory.register') }}" class="w-full sm:w-auto text-center bg-white/10 hover:bg-white/20 text-white font-bold px-4 py-3 rounded-full border border-white/20 transition-all text-xs tracking-wider uppercase font-sans">
                                                            Advertise Here
                                                        </a>
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>

                                {{-- Carousel Dots Navigation --}}
                                <div class="absolute bottom-3 left-1/2 -translate-x-1/2 flex items-center gap-2 z-20 bg-black/50 backdrop-blur-xs px-3 py-1.5 rounded-full border border-white/10">
                                    @foreach($billboardAds as $index => $billboardAd)
                                        <button @click="activeSlide = {{ $index }}" 
                                                :class="activeSlide === {{ $index }} ? 'w-6 bg-[#FE3813]' : 'w-2 bg-white/60 hover:bg-white'" 
                                                class="h-2 rounded-full transition-all duration-300"
                                                aria-label="Slide {{ $index + 1 }}"></button>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            {{-- Single Billboard Ad --}}
                            @php
                                $singleAd = $billboardAds->first();
                                $bImg = $singleAd->getBannerImageUrl();
                            @endphp
                            @if($singleAd->ad_code)
                                <div class="w-full bg-white rounded-2xl p-4 border border-gray-200 shadow-sm overflow-hidden flex justify-center">
                                    {!! $singleAd->ad_code !!}
                                </div>
                            @elseif($bImg)
                                {{-- Big Full Banner Image --}}
                                <div class="relative w-full rounded-2xl overflow-hidden shadow-md border border-gray-200/90 bg-stone-950 group">
                                    <a href="{{ $singleAd->cta_url ?: route('directory.register') }}" 
                                       {{ $singleAd->cta_url ? 'target="_blank" rel="noopener noreferrer"' : '' }} 
                                       class="block w-full">
                                        <img src="{{ $bImg }}" 
                                             alt="{{ $singleAd->title }}" 
                                             onerror="if(!this.src.includes('/public/')){ this.src = this.src.replace('/images/', '/public/images/'); }"
                                             class="w-full h-auto max-h-[280px] sm:max-h-[320px] md:max-h-[380px] object-cover md:object-contain mx-auto group-hover:opacity-95 transition-all duration-300" 
                                             loading="lazy" 
                                             referrerpolicy="no-referrer">
                                    </a>
                                    <span class="absolute top-3 right-3 bg-black/75 backdrop-blur-xs text-white text-[10px] font-sans font-bold px-2.5 py-0.5 rounded-full uppercase tracking-wider z-10 border border-white/20">
                                        {{ $singleAd->badge_text ?: 'Ad · विज्ञापन' }}
                                    </span>
                                </div>
                            @else
                                {{-- Styled Text Billboard Card --}}
                                <div class="w-full bg-gradient-to-r from-stone-900 via-neutral-900 to-stone-950 text-white border border-red-500/30 rounded-2xl p-6 md:p-8 shadow-xl flex flex-col lg:flex-row items-center justify-between gap-6 relative overflow-hidden group">
                                    <div class="absolute -right-10 -top-10 w-48 h-48 bg-red-500/10 rounded-full blur-3xl pointer-events-none"></div>
                                    <div class="absolute top-3 right-4">
                                        <span class="text-[9px] font-sans font-bold uppercase tracking-widest bg-red-500/20 text-red-300 border border-red-500/30 px-2 py-0.5 rounded">
                                            {{ $singleAd->badge_text ?: 'Ad · विज्ञापन' }}
                                        </span>
                                    </div>

                                    <div class="flex items-center gap-5 z-10 w-full lg:w-auto">
                                        @if($singleAd->icon)
                                            <div class="w-16 h-16 md:w-20 md:h-20 rounded-2xl bg-gradient-to-br from-[#FE3813] to-red-700 flex items-center justify-center text-3xl md:text-4xl shadow-lg shrink-0 border border-red-400">
                                                {{ $singleAd->icon }}
                                            </div>
                                        @endif

                                        <div class="space-y-1">
                                            @if($singleAd->subtitle)
                                                <div class="flex items-center gap-2 flex-wrap">
                                                    <span class="bg-[#FE3813] text-white text-[10px] font-sans font-black uppercase px-2 py-0.5 rounded tracking-wider">
                                                        {{ $singleAd->subtitle }}
                                                    </span>
                                                </div>
                                            @endif
                                            <h3 class="font-display font-black text-xl md:text-2xl text-white tracking-tight">
                                                {{ $singleAd->title }}
                                            </h3>
                                            @if($singleAd->description)
                                                <p class="font-sans text-xs md:text-sm text-gray-300 max-w-xl font-light">
                                                    {{ $singleAd->description }}
                                                </p>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="flex flex-col sm:flex-row items-center gap-3 shrink-0 z-10 w-full lg:w-auto justify-end">
                                        @if($singleAd->phone)
                                            <div class="text-right hidden sm:block pr-2">
                                                <span class="text-[10px] text-gray-400 uppercase tracking-widest block font-sans">Helpline &amp; Booking</span>
                                                <span class="text-base font-bold text-red-400 font-mono tracking-tight">{{ $singleAd->phone }}</span>
                                            </div>
                                        @endif
                                        @if($singleAd->cta_url && $singleAd->cta_text)
                                            <a href="{{ $singleAd->cta_url }}" class="w-full sm:w-auto text-center bg-[#FE3813] hover:bg-[#E02E0D] text-white font-black px-6 py-3 rounded-full shadow-md shadow-red-500/25 transition-all text-xs tracking-wider uppercase font-sans hover:scale-105">
                                                {{ $singleAd->cta_text }} &rarr;
                                            </a>
                                        @endif
                                        <a href="{{ route('directory.register') }}" class="w-full sm:w-auto text-center bg-white/10 hover:bg-white/20 text-white font-bold px-4 py-3 rounded-full border border-white/20 transition-all text-xs tracking-wider uppercase font-sans">
                                            Advertise Here
                                        </a>
                                    </div>
                                </div>
                            @endif
                        @endif
                    @else
                        <!-- Full-Banner Fallback if no billboard ad active in Admin -->
                        <div class="relative w-full rounded-2xl overflow-hidden shadow-md border border-gray-200/90 bg-stone-950 group">
                            <a href="{{ route('directory.register') }}" class="block w-full">
                                <img src="{{ asset('images/ads/banner-advertise.svg') }}" 
                                     alt="Advertise on UjjainWale - 50,000+ Daily Readers" 
                                     onerror="if(!this.src.includes('/public/')){ this.src = this.src.replace('/images/', '/public/images/'); }"
                                     class="w-full h-auto max-h-[280px] sm:max-h-[320px] md:max-h-[380px] object-cover md:object-contain mx-auto group-hover:opacity-95 transition-all duration-300" 
                                     loading="lazy">
                            </a>
                            <span class="absolute top-3 right-3 bg-black/75 backdrop-blur-xs text-white text-[10px] font-sans font-bold px-2.5 py-0.5 rounded-full uppercase tracking-wider z-10 border border-white/20">
                                Featured Partner
                            </span>
                        </div>
                    @endif

                    <!-- Left & Right Featured Advertisements Grid (Inline fallback on Mobile & Tablet < 1024px) -->
                    @if($leftAd || $rightAd)
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 lg:hidden">
                            <!-- Left Advertisement -->
                            @if($leftAd)
                                @php
                                    $lImg = $leftAd->getBannerImageUrl();
                                @endphp
                                <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-8 flex flex-col justify-between relative overflow-hidden group hover:shadow-xl hover:border-slate-300 transition-all">
                                    <div class="absolute -right-10 -bottom-10 w-36 h-36 bg-red-50/60 rounded-full blur-2xl pointer-events-none"></div>

                                    <div>
                                        <div class="flex items-center justify-between mb-5 sm:mb-6">
                                            <span class="inline-flex items-center gap-1.5 bg-red-50 border border-red-200 text-[#FE3813] px-3 py-1 rounded-full text-[10px] font-sans font-black tracking-widest uppercase">
                                                <span class="w-1.5 h-1.5 rounded-full bg-[#FE3813]"></span>
                                                {{ $leftAd->badge_text ?: 'Sponsored · विज्ञापन' }}
                                            </span>
                                            <span class="text-xs text-amber-500 font-sans font-bold">★★★★★ 4.9</span>
                                        </div>

                                        <div class="flex items-start gap-4 sm:gap-5 mb-6 sm:mb-8">
                                            @if($lImg)
                                                <div class="w-20 h-20 rounded-2xl overflow-hidden shrink-0 border border-slate-200 shadow-sm bg-white">
                                                    <img src="{{ $lImg }}" alt="{{ $leftAd->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform">
                                                </div>
                                            @elseif($leftAd->icon)
                                                <div class="w-16 h-16 rounded-2xl bg-slate-50 border border-slate-200 text-3xl flex items-center justify-center shrink-0 shadow-sm">
                                                    {{ $leftAd->icon }}
                                                </div>
                                            @endif
                                            <div>
                                                @if($leftAd->subtitle)
                                                    <span class="text-xs font-bold text-gray-500 block mb-0.5">
                                                        {{ $leftAd->subtitle }}
                                                    </span>
                                                @endif
                                                <h3 class="font-display font-black text-xl text-ink leading-tight">
                                                    {{ $leftAd->title }}
                                                </h3>
                                            </div>
                                        </div>

                                        @if($leftAd->description)
                                            <p class="text-xs md:text-sm text-gray-600 font-normal leading-relaxed mb-6 sm:mb-8">
                                                {{ $leftAd->description }}
                                            </p>
                                        @endif
                                    </div>

                                    <div class="pt-5 sm:pt-6 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-3">
                                        @if($leftAd->phone)
                                            <div>
                                                <span class="text-[9px] font-sans font-bold text-gray-400 uppercase tracking-widest block">Helpline</span>
                                                <a href="tel:{{ $leftAd->phone }}" class="text-sm font-black font-mono text-ink hover:text-[#FE3813] block transition-colors">
                                                    📞 {{ $leftAd->phone }}
                                                </a>
                                            </div>
                                        @endif
                                        @if($leftAd->cta_url && $leftAd->cta_text)
                                            <a href="{{ $leftAd->cta_url }}" class="w-full sm:w-auto text-center bg-[#FE3813] hover:bg-[#E02E0D] text-white font-black text-xs uppercase tracking-wider px-6 py-3 rounded-xl shadow-md shadow-red-500/20 hover:scale-105 transition-all">
                                                {{ $leftAd->cta_text }} &rarr;
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            @endif

                            <!-- Right Advertisement -->
                            @if($rightAd)
                                @php
                                    $rImg = $rightAd->getBannerImageUrl();
                                @endphp
                                <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-8 flex flex-col justify-between relative overflow-hidden group hover:shadow-xl hover:border-slate-300 transition-all">
                                    <div class="absolute -right-10 -bottom-10 w-36 h-36 bg-red-50/60 rounded-full blur-2xl pointer-events-none"></div>

                                    <div>
                                        <div class="flex items-center justify-between mb-5 sm:mb-6">
                                            <span class="inline-flex items-center gap-1.5 bg-red-50 border border-red-200 text-[#FE3813] px-3 py-1 rounded-full text-[10px] font-sans font-black tracking-widest uppercase">
                                                <span class="w-1.5 h-1.5 rounded-full bg-[#FE3813]"></span>
                                                {{ $rightAd->badge_text ?: 'Sponsored · प्रायोजक' }}
                                            </span>
                                            <span class="text-xs text-amber-500 font-sans font-bold">★★★★★ 4.9</span>
                                        </div>

                                        <div class="flex items-start gap-4 sm:gap-5 mb-6 sm:mb-8">
                                            @if($rImg)
                                                <div class="w-20 h-20 rounded-2xl overflow-hidden shrink-0 border border-slate-200 shadow-sm bg-white">
                                                    <img src="{{ $rImg }}" alt="{{ $rightAd->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform">
                                                </div>
                                            @elseif($rightAd->icon)
                                                <div class="w-16 h-16 rounded-2xl bg-slate-50 border border-slate-200 text-3xl flex items-center justify-center shrink-0 shadow-sm">
                                                    {{ $rightAd->icon }}
                                                </div>
                                            @endif
                                            <div>
                                                @if($rightAd->subtitle)
                                                    <span class="text-xs font-bold text-gray-500 block mb-0.5">
                                                        {{ $rightAd->subtitle }}
                                                    </span>
                                                @endif
                                                <h3 class="font-display font-black text-xl text-ink leading-tight">
                                                    {{ $rightAd->title }}
                                                </h3>
                                            </div>
                                        </div>

                                        @if($rightAd->description)
                                            <p class="text-xs md:text-sm text-gray-600 font-normal leading-relaxed mb-6 sm:mb-8">
                                                {{ $rightAd->description }}
                                            </p>
                                        @endif
                                    </div>

                                    <div class="pt-5 sm:pt-6 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-3">
                                        @if($rightAd->phone)
                                            <div>
                                                <span class="text-[9px] font-sans font-bold text-gray-400 uppercase tracking-widest block">Helpline</span>
                                                <a href="tel:{{ $rightAd->phone }}" class="text-sm font-black font-mono text-ink hover:text-[#FE3813] block transition-colors">
                                                    📞 {{ $rightAd->phone }}
                                                </a>
                                            </div>
                                        @endif
                                        @if($rightAd->cta_url && $rightAd->cta_text)
                                            <a href="{{ $rightAd->cta_url }}" class="w-full sm:w-auto text-center bg-[#FE3813] hover:bg-[#E02E0D] text-white font-black text-xs uppercase tracking-wider px-6 py-3 rounded-xl shadow-md shadow-red-500/20 hover:scale-105 transition-all">
                                                {{ $rightAd->cta_text }} &rarr;
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif

                    <!-- Sponsor Cards (Admin Managed Grid) -->
                    @if($sponsorCards->isNotEmpty())
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-{{ min($sponsorCards->count(), 2) }} gap-4">
                            @foreach($sponsorCards as $sc)
                                @php
                                    $scImg = $sc->getBannerImageUrl();
                                @endphp
                                @if($sc->ad_code)
                                    <div class="bg-white border border-gray-200 rounded-xl p-3 shadow-sm flex items-center justify-center overflow-hidden">
                                        {!! $sc->ad_code !!}
                                    </div>
                                @else
                                    <div class="bg-white border border-slate-200 rounded-2xl p-4 md:p-5 flex items-center justify-between gap-4 shadow-sm relative group hover:border-slate-300 hover:shadow-md transition-all">
                                        <div class="flex items-center gap-3.5">
                                            @if($scImg)
                                                <div class="w-14 h-14 rounded-xl overflow-hidden shrink-0 border border-slate-200 shadow-xs bg-white">
                                                    <img src="{{ $scImg }}" alt="{{ $sc->title }}" class="w-full h-full object-cover">
                                                </div>
                                            @elseif($sc->icon)
                                                <div class="w-12 h-12 rounded-xl bg-slate-50 border border-slate-200 text-2xl flex items-center justify-center shrink-0 shadow-xs">
                                                    {{ $sc->icon }}
                                                </div>
                                            @endif
                                            <div>
                                                <div class="flex items-center gap-2 mb-0.5">
                                                    <span class="text-[9px] font-sans font-bold uppercase tracking-wider text-[#FE3813] bg-red-50 border border-red-100 px-2 py-0.5 rounded-full">
                                                        {{ $sc->badge_text ?: 'Sponsored · विज्ञापन' }}
                                                    </span>
                                                    @if($sc->subtitle)
                                                        <span class="text-[10px] text-gray-500 font-sans font-medium">{{ $sc->subtitle }}</span>
                                                    @endif
                                                </div>
                                                <h4 class="font-display font-bold text-base text-ink leading-tight">
                                                    {{ $sc->title }}
                                                </h4>
                                                @if($sc->description)
                                                    <p class="text-xs text-gray-600 font-sans mt-0.5 line-clamp-2">
                                                        {{ $sc->description }}
                                                    </p>
                                                @endif
                                            </div>
                                        </div>
                                        @if($sc->cta_url && $sc->cta_text)
                                            <a href="{{ $sc->cta_url }}" class="shrink-0 bg-white hover:bg-[#FE3813] hover:text-white hover:border-[#FE3813] text-ink border border-slate-200 text-xs font-sans font-bold px-4 py-2 rounded-xl transition-all shadow-xs">
                                                {{ $sc->cta_text }}
                                            </a>
                                        @endif
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </section>

        <!-- ============================================== -->
        <!-- 2. BREAKING NEWS (Not all News - Curated 4)   -->
        <!-- ============================================== -->
        @if($breakingNews->isNotEmpty())
            <section aria-label="Breaking News">
                <div class="flex items-center justify-between border-b-2 border-red-600/20 pb-3 mb-8">
                    <div class="flex items-center gap-3">
                        <span class="relative flex h-3.5 w-3.5">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-3.5 w-3.5 bg-red-600"></span>
                        </span>
                        <h2 class="font-display font-black text-2xl md:text-3xl text-ink uppercase tracking-tight flex items-center gap-2">
                            Breaking News
                            <span class="hidden sm:inline-block text-[11px] font-sans font-bold bg-red-600 text-white px-2.5 py-0.5 rounded-full tracking-wider uppercase">Live</span>
                        </h2>
                    </div>
                    <a href="{{ url('/trending') }}" class="font-sans font-bold text-xs text-red-600 hover:text-red-700 transition-colors uppercase tracking-widest flex items-center gap-1">
                        View All Trending &rarr;
                    </a>
                </div>

                @php
                    $leadStory = $breakingNews->first();
                    $sideStories = $breakingNews->skip(1)->take(5);
                @endphp

                <div class="grid grid-cols-1 xl:grid-cols-12 gap-8 items-start">
                    <!-- Main Lead Breaking Story (Left 7 Cols) -->
                    @if($leadStory)
                        <div class="xl:col-span-7">
                            <x-article-card :article="$leadStory" variant="standard" />
                        </div>
                    @endif

                    <!-- Side Breaking Stories (Right 5 Cols) -->
                    <div class="xl:col-span-5 flex flex-col justify-between divide-y divide-gray-100 bg-white rounded-2xl p-5 md:p-6 border border-gray-100 shadow-sm">
                        <div class="space-y-4">
                            @foreach($sideStories as $story)
                                @php
                                    $isExt = $story instanceof \App\Models\ExternalHeadline;
                                    $storyImg = $isExt ? $story->thumbnail_url : ($story->getFirstMediaUrl('featured_image') ?: ($story->getFirstMediaUrl('cover') ?: $story->getFirstMediaUrl('media')));
                                    $storyCat = $story->categories->first()?->name ?? ($isExt ? ($story->newsSource?->name ?: 'Live News') : 'News');
                                    $storyUrl = $isExt ? route('external.show', $story) : route('articles.show', $story);
                                    $storyTime = $story->published_at ? ($story->published_at->isToday() ? $story->published_at->diffForHumans() : $story->published_at->format('M j, Y')) : ($story->created_at?->format('M j, Y') ?? 'Recent');
                                @endphp
                                <article class="flex items-start gap-4 group pt-3.5 first:pt-0">
                                    <a href="{{ $storyUrl }}" class="w-20 h-20 sm:w-24 sm:h-24 rounded-xl overflow-hidden shrink-0 bg-gray-100 block border border-gray-100 shadow-xs relative">
                                        @if($storyImg)
                                            <img src="{{ $storyImg }}" 
                                                 alt="{{ $story->title }}" 
                                                 referrerpolicy="no-referrer"
                                                 loading="lazy"
                                                 onerror="this.onerror=null; this.src='{{ asset('images/ujjain-wale.jpeg') }}';"
                                                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                                        @else
                                            <img src="{{ asset('images/ujjain-wale.jpeg') }}" 
                                                 alt="{{ $story->title }}" 
                                                 class="w-full h-full object-cover opacity-80">
                                        @endif
                                        @if($isExt)
                                            <span class="absolute bottom-1 right-1 bg-red-600 text-white text-[8px] font-sans font-bold px-1.5 py-0.2 rounded uppercase">Live</span>
                                        @endif
                                    </a>
                                    <div class="flex-grow min-w-0">
                                        <div class="flex items-center gap-1.5 mb-1">
                                            @if($isExt)
                                                <span class="text-[9px] font-sans font-black text-red-700 bg-red-50 border border-red-200 px-1.5 py-0.2 rounded uppercase tracking-wider">
                                                    {{ $story->newsSource?->name ?: 'Live' }}
                                                </span>
                                            @endif
                                            <span class="text-gray-600 font-sans font-bold text-[10px] tracking-wider uppercase truncate">
                                                {{ str_replace('उज्जैन>', '', $storyCat) }}
                                            </span>
                                        </div>
                                        <h3 class="font-sans font-bold text-sm sm:text-base text-ink group-hover:text-red-600 transition-colors line-clamp-2 leading-snug mb-1">
                                            <a href="{{ $storyUrl }}">{{ $story->title }}</a>
                                        </h3>
                                        <span class="text-[10px] sm:text-[11px] font-sans font-medium text-gray-400 block tracking-wide">
                                            {{ $storyTime }}
                                        </span>
                                    </div>
                                </article>
                            @endforeach
                        </div>

                        <div class="pt-4 mt-4 border-t border-gray-100">
                            <a href="{{ url('/trending') }}" class="w-full py-2.5 text-center block bg-gray-50 hover:bg-gray-100 text-ink font-sans font-bold text-xs uppercase tracking-wider rounded-xl transition-colors">
                                Browse All Live &amp; Trending Stories &rarr;
                            </a>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        <!-- In-Feed Leaderboard Sponsor Ad (Admin Managed) -->
        @if($inFeedAd)
            @if($inFeedAd->ad_code)
                <div class="w-full bg-white border border-gray-200 rounded-2xl p-4 shadow-sm flex items-center justify-center overflow-hidden">
                    {!! $inFeedAd->ad_code !!}
                </div>
            @else
                @php
                    $inFeedImg = $inFeedAd->getBannerImageUrl();
                @endphp
                @if($inFeedImg)
                    {{-- Big In-Feed Banner Image --}}
                    <div class="relative w-full rounded-2xl overflow-hidden shadow-md border border-gray-200/90 bg-stone-950 group">
                        <a href="{{ $inFeedAd->cta_url ?: route('directory.register') }}" 
                           {{ $inFeedAd->cta_url ? 'target="_blank" rel="noopener noreferrer"' : '' }} 
                           class="block w-full">
                            <img src="{{ $inFeedImg }}" 
                                 alt="{{ $inFeedAd->title }}" 
                                 onerror="if(!this.src.includes('/public/')){ this.src = this.src.replace('/images/', '/public/images/'); }"
                                 class="w-full h-auto max-h-[240px] sm:max-h-[280px] md:max-h-[300px] object-cover md:object-contain mx-auto group-hover:opacity-95 transition-all duration-300" 
                                 loading="lazy" 
                                 referrerpolicy="no-referrer">
                        </a>
                        <span class="absolute top-3 right-3 bg-black/75 backdrop-blur-xs text-white text-[10px] font-sans font-bold px-2.5 py-0.5 rounded-full uppercase tracking-wider z-10 border border-white/20">
                            {{ $inFeedAd->badge_text ?: 'Special Sponsor · प्रायोजक' }}
                        </span>
                    </div>
                @else
                    {{-- Styled Text In-Feed Card --}}
                    <div class="w-full bg-white border border-slate-200 rounded-3xl p-6 md:p-8 shadow-sm flex flex-col lg:flex-row items-center justify-between gap-6 relative overflow-hidden group hover:shadow-md hover:border-slate-300 transition-all">
                        <div class="absolute -right-12 -bottom-12 w-48 h-48 bg-red-50/50 rounded-full blur-2xl pointer-events-none"></div>

                        <div class="flex items-center gap-5 z-10 w-full lg:w-auto">
                            @if($inFeedAd->icon)
                                <div class="w-16 h-16 md:w-20 md:h-20 rounded-2xl bg-red-50 text-3xl md:text-4xl flex items-center justify-center shrink-0 shadow-xs border border-red-200">
                                    {{ $inFeedAd->icon }}
                                </div>
                            @endif
                            <div class="space-y-1">
                                <div class="flex items-center gap-2 mb-1 flex-wrap">
                                    <span class="text-[10px] font-sans font-black uppercase tracking-widest text-[#FE3813] bg-red-50 px-3 py-0.5 rounded-full border border-red-200">
                                        {{ $inFeedAd->badge_text ?: 'Special Sponsor · प्रायोजक' }}
                                    </span>
                                    @if($inFeedAd->subtitle)
                                        <span class="text-xs text-gray-500 font-sans font-bold bg-gray-50 px-2.5 py-0.5 rounded-full border border-gray-200">{{ $inFeedAd->subtitle }}</span>
                                    @endif
                                </div>
                                <h3 class="font-display font-black text-xl md:text-2xl text-ink leading-tight">
                                    {{ $inFeedAd->title }}
                                </h3>
                                @if($inFeedAd->description)
                                    <p class="text-xs md:text-sm text-gray-600 font-normal leading-relaxed max-w-2xl">
                                        {{ $inFeedAd->description }}
                                    </p>
                                @endif
                            </div>
                        </div>
                        <div class="flex flex-col sm:flex-row items-center gap-3 shrink-0 z-10 w-full lg:w-auto justify-end">
                            @if($inFeedAd->phone)
                                <div class="text-right hidden sm:block pr-2">
                                    <span class="text-[10px] text-gray-400 uppercase tracking-widest block font-sans">Helpline</span>
                                    <span class="text-sm font-bold text-ink font-mono tracking-tight">{{ $inFeedAd->phone }}</span>
                                </div>
                            @endif
                            @if($inFeedAd->cta_url && $inFeedAd->cta_text)
                                <a href="{{ $inFeedAd->cta_url }}" class="w-full sm:w-auto text-center bg-[#FE3813] hover:bg-[#E02E0D] text-white font-sans font-black text-xs md:text-sm uppercase tracking-wider px-7 py-3.5 rounded-full transition-all shadow-md shadow-red-500/20 hover:scale-105">
                                    {{ $inFeedAd->cta_text }} &rarr;
                                </a>
                            @endif
                        </div>
                    </div>
                @endif
            @endif
        @endif

        <!-- ============================================== -->
        <!-- LIVE AGGREGATED UJJAIN HEADLINES (दैनिक भास्कर & लाइव हिन्दुस्तान) -->
        <!-- ============================================== -->
        @if(isset($latestHeadlines) && $latestHeadlines->isNotEmpty())
            <section aria-label="Latest Live Headlines" class="bg-slate-50/80 rounded-3xl p-6 md:p-8 border border-slate-200/80 shadow-xs">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 mb-6 border-b border-slate-200/80 gap-4">
                    <div>
                        <div class="flex items-center gap-2 mb-1">
                            <span class="relative flex h-2.5 w-2.5">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-[#FE3813]"></span>
                            </span>
                            <span class="text-[10px] font-sans font-black uppercase tracking-widest text-[#FE3813] bg-red-50 px-2.5 py-0.5 rounded-full border border-red-200">
                                उज्जैन समाचार &middot; Live Local Updates
                            </span>
                        </div>
                        <h2 class="font-display font-black text-2xl md:text-3xl text-ink uppercase tracking-tight">
                            Latest Ujjain Headlines
                        </h2>
                    </div>
                    <a href="{{ route('external.index', ['category' => 'ujjain-news']) }}" class="inline-flex items-center gap-1 font-sans font-bold text-xs text-ink hover:text-[#FE3813] bg-white hover:bg-red-50 px-4 py-2 rounded-xl transition-all border border-slate-200 hover:border-red-200 shadow-xs self-start sm:self-auto">
                        View All Ujjain News &rarr;
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
                    @foreach($latestHeadlines as $headline)
                        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs hover:shadow-md transition-all flex flex-col justify-between group">
                            <div>
                                @if($headline->thumbnail_url)
                                    <div class="h-44 -mx-5 -mt-5 mb-4 overflow-hidden rounded-t-2xl bg-gray-100">
                                        <img src="{{ $headline->thumbnail_url }}" 
                                             alt="{{ $headline->title }}" 
                                             loading="lazy" 
                                             referrerpolicy="no-referrer"
                                             onerror="this.onerror=null; this.src='{{ asset('images/ujjain-wale.jpeg') }}';"
                                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                                    </div>
                                @endif
                                <div class="flex items-center gap-2 mb-2 flex-wrap">
                                    <span class="text-[10px] font-sans font-black text-blue-900 bg-blue-50 px-2 py-0.5 rounded border border-blue-200 uppercase tracking-wider">
                                        {{ $headline->newsSource?->name ?: 'News' }}
                                    </span>
                                    @if($headline->categories->isNotEmpty())
                                        @foreach($headline->categories->take(2) as $hCat)
                                            <span class="text-[10px] font-sans font-bold text-gray-700 bg-gray-50 px-2 py-0.5 rounded border border-gray-200">
                                                {{ $hCat->name }}
                                            </span>
                                        @endforeach
                                    @endif
                                </div>
                                <h3 class="font-display font-bold text-base text-ink group-hover:text-[#FE3813] transition-colors line-clamp-2 leading-snug mb-2">
                                    <a href="{{ route('external.show', $headline) }}">{{ $headline->title }}</a>
                                </h3>
                                @if($headline->original_snippet)
                                    <p class="text-xs text-gray-600 line-clamp-2 font-light leading-relaxed mb-4">
                                        {{ Str::limit(strip_tags($headline->original_snippet), 140) }}
                                    </p>
                                @endif
                            </div>
                            <div class="flex items-center justify-between pt-3 border-t border-gray-100 text-[11px] font-sans text-gray-400">
                                <span>{{ ($headline->published_at ?? $headline->fetched_at)?->diffForHumans() }}</span>
                                <a href="{{ route('external.show', $headline) }}" class="font-bold text-[#FE3813] hover:text-[#E02E0D] transition-colors">
                                    Read Story &rarr;
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <!-- ============================================== -->
        <!-- UJJAINWALE FB (Facebook Group & Page Feed)     -->
        <!-- ============================================== -->
        @php
            $fbGroupUrl = $ujjainwaleFbSource?->website_url ?: 'https://www.facebook.com/groups/UjjainWale';
        @endphp
        <section aria-label="Ujjainwale FB" class="bg-gradient-to-b from-[#F3F7FF] via-white to-slate-50/70 rounded-3xl p-6 md:p-8 border border-blue-200/80 shadow-xs">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-5 mb-6 border-b border-blue-100 gap-4">
                <div class="flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-2xl bg-[#1877F2] text-white flex items-center justify-center shadow-sm shadow-blue-500/25 shrink-0">
                        <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M22.675 0H1.325C.593 0 0 .593 0 1.325v21.351C0 23.407.593 24 1.325 24H12.82v-9.294H9.692v-3.622h3.128V8.413c0-3.1 1.893-4.788 4.659-4.788 1.325 0 2.463.099 2.795.143v3.24l-1.918.001c-1.504 0-1.795.715-1.795 1.763v2.313h3.587l-.467 3.622h-3.12V24h6.116c.73 0 1.323-.593 1.323-1.325V1.325C24 .593 23.407 0 22.675 0z"/>
                        </svg>
                    </div>
                    <div>
                        <p class="text-[11px] font-sans font-bold uppercase tracking-widest text-[#1877F2] mb-0.5">
                            UjjainWale Community &middot; फेसबुक ग्रुप अपडेट्स
                        </p>
                        <h2 class="font-display font-black text-2xl md:text-3xl text-ink uppercase tracking-tight leading-none">
                            Ujjainwale FB
                        </h2>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 self-start sm:self-auto">
                    <a href="{{ $fbGroupUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 font-sans font-bold text-xs text-white bg-[#1877F2] hover:bg-[#1565D8] px-4 py-2.5 rounded-xl transition-all shadow-xs hover:shadow-sm">
                        <span>Join Group</span>
                        <span>&#8599;</span>
                    </a>
                    @if(isset($ujjainwaleFbHeadlines) && $ujjainwaleFbHeadlines->isNotEmpty())
                        <a href="{{ route('external.index', ['source' => 'facebook']) }}" class="inline-flex items-center gap-1 font-sans font-bold text-xs text-slate-700 hover:text-[#1877F2] bg-white hover:bg-blue-50 px-4 py-2.5 rounded-xl transition-all border border-slate-200 hover:border-blue-200 shadow-2xs">
                            View All &rarr;
                        </a>
                    @endif
                </div>
            </div>

            @if(isset($ujjainwaleFbHeadlines) && $ujjainwaleFbHeadlines->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
                    @foreach($ujjainwaleFbHeadlines as $fbPost)
                        @php
                            $fbTime = ($fbPost->published_at ?? $fbPost->fetched_at)?->diffForHumans(short: true);
                            $fbPrimaryCat = $fbPost->categories->first(fn ($c) => $c->slug !== 'ujjain-news') ?? $fbPost->categories->first();
                            $fbTitleClean = trim((string) $fbPost->title);
                            $fbSnippetClean = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $fbPost->original_snippet)) ?? '');
                            $titlePrefix = mb_substr($fbTitleClean, 0, min(18, mb_strlen($fbTitleClean)));
                            $isSnippetContinuation = $fbSnippetClean !== '' && $titlePrefix !== '' && str_starts_with($fbSnippetClean, $titlePrefix);
                            $displayTitle = ($isSnippetContinuation && mb_strlen($fbSnippetClean) <= 95) ? $fbSnippetClean : $fbTitleClean;
                            $showExcerpt = $fbSnippetClean !== ''
                                && $fbSnippetClean !== $displayTitle
                                && ! ($isSnippetContinuation && mb_strlen($fbSnippetClean) <= 95);
                        @endphp
                        <article class="bg-white rounded-2xl overflow-hidden border border-slate-200/80 hover:border-blue-300 shadow-2xs hover:shadow-lg transition-all flex flex-col justify-between group h-full">
                            @if($fbPost->facebook_embed_src)
                                <div class="p-5 flex flex-col flex-1">
                                    <div class="flex items-center justify-between gap-2 mb-3">
                                        <span class="inline-flex items-center gap-1.5 text-[11px] font-sans font-bold text-[#1877F2]">
                                            <span class="w-5 h-5 rounded-full bg-[#1877F2] text-white inline-flex items-center justify-center">
                                                <svg class="w-2.5 h-2.5 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path d="M22.675 0H1.325C.593 0 0 .593 0 1.325v21.351C0 23.407.593 24 1.325 24H12.82v-9.294H9.692v-3.622h3.128V8.413c0-3.1 1.893-4.788 4.659-4.788 1.325 0 2.463.099 2.795.143v3.24l-1.918.001c-1.504 0-1.795.715-1.795 1.763v2.313h3.587l-.467 3.622h-3.12V24h6.116c.73 0 1.323-.593 1.323-1.325V1.325C24 .593 23.407 0 22.675 0z"/>
                                                </svg>
                                            </span>
                                            <span>{{ $fbPost->author_name ?: ($fbPost->newsSource?->name ?: 'Ujjainwale FB') }}</span>
                                        </span>
                                        @if($fbTime)
                                            <span class="text-[11px] font-sans text-slate-400 whitespace-nowrap">{{ $fbTime }}</span>
                                        @endif
                                    </div>
                                    <h3 class="font-display font-bold text-[17px] text-slate-900 group-hover:text-[#1877F2] transition-colors line-clamp-2 leading-snug mb-3">
                                        <a href="{{ route('external.show', $fbPost) }}">{{ $fbPost->title }}</a>
                                    </h3>
                                    <div class="w-full overflow-hidden rounded-xl border border-slate-200/80 bg-white flex-1">
                                        <iframe src="{{ $fbPost->facebook_embed_src }}"
                                                title="{{ $fbPost->title }}"
                                                class="w-full border-0 overflow-hidden"
                                                height="360"
                                                scrolling="no"
                                                frameborder="0"
                                                allowfullscreen="true"
                                                loading="lazy"
                                                allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share"></iframe>
                                    </div>
                                </div>
                            @else
                                <!-- Uniform Flush Top Visual -->
                                <a href="{{ route('external.show', $fbPost) }}" data-fb-media class="relative block aspect-[16/10] w-full overflow-hidden border-b border-slate-100 {{ $fbPost->thumbnail_url ? 'bg-slate-100' : 'bg-white' }}">
                                    @if($fbPost->thumbnail_url)
                                        <img src="{{ $fbPost->thumbnail_url }}"
                                             alt="{{ $displayTitle }}"
                                             loading="lazy"
                                             referrerpolicy="no-referrer"
                                             onerror="if(this.src.includes('/storage/') && !this.src.includes('/storage/app/public/')){ this.src = this.src.replace('/storage/', '/storage/app/public/'); } else { this.onerror=null; this.className='w-full h-full object-contain p-7 bg-white'; this.src='{{ asset('images/ujjain-wale.jpeg') }}'; }"
                                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                                    @else
                                        <img src="{{ asset('images/ujjain-wale.jpeg') }}"
                                             alt="{{ $displayTitle }}"
                                             loading="lazy"
                                             class="w-full h-full object-contain p-7 bg-white">
                                    @endif

                                    <div class="absolute inset-x-3 top-3 flex items-center justify-between gap-2 pointer-events-none">
                                        <span class="inline-flex items-center gap-1.5 bg-[#1877F2]/95 backdrop-blur-xs text-white text-[10px] font-sans font-bold uppercase tracking-wider px-2.5 py-1 rounded-full shadow-xs">
                                            <svg class="w-2.5 h-2.5 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                                                <path d="M22.675 0H1.325C.593 0 0 .593 0 1.325v21.351C0 23.407.593 24 1.325 24H12.82v-9.294H9.692v-3.622h3.128V8.413c0-3.1 1.893-4.788 4.659-4.788 1.325 0 2.463.099 2.795.143v3.24l-1.918.001c-1.504 0-1.795.715-1.795 1.763v2.313h3.587l-.467 3.622h-3.12V24h6.116c.73 0 1.323-.593 1.323-1.325V1.325C24 .593 23.407 0 22.675 0z"/>
                                            </svg>
                                            <span>Ujjainwale FB</span>
                                        </span>
                                        @if($fbTime)
                                            <span class="bg-slate-900/75 backdrop-blur-xs text-white text-[10px] font-sans font-semibold px-2.5 py-1 rounded-full whitespace-nowrap">
                                                {{ $fbTime }}
                                            </span>
                                        @endif
                                    </div>
                                </a>

                                <!-- Card Content Body -->
                                <div class="p-5 flex flex-col flex-1">
                                    @if($fbPost->author_name || $fbPrimaryCat)
                                        <div class="flex items-center justify-between gap-2 mb-2.5">
                                            @if($fbPost->author_name)
                                                <div class="flex items-center gap-1.5 min-w-0">
                                                    <span class="w-5 h-5 rounded-full bg-blue-50 border border-blue-200/80 text-[#1877F2] inline-flex items-center justify-center text-[10px] font-black uppercase shrink-0">
                                                        {{ mb_substr($fbPost->author_name, 0, 1) }}
                                                    </span>
                                                    <span class="text-xs font-sans font-semibold text-slate-700 truncate">
                                                        {{ $fbPost->author_name }}
                                                    </span>
                                                </div>
                                            @endif
                                            @if($fbPrimaryCat)
                                                <span class="shrink-0 text-[10px] font-sans font-bold text-slate-600 bg-slate-100 px-2.5 py-0.5 rounded-full border border-slate-200/70">
                                                    {{ str_replace('उज्जैन>', '', $fbPrimaryCat->name) }}
                                                </span>
                                            @endif
                                        </div>
                                    @endif

                                    <h3 class="font-display font-bold text-[17px] text-slate-900 group-hover:text-[#1877F2] transition-colors line-clamp-2 leading-snug mb-2">
                                        <a href="{{ route('external.show', $fbPost) }}">{{ $displayTitle }}</a>
                                    </h3>

                                    @if($showExcerpt)
                                        <p class="text-[13px] text-slate-600 font-sans leading-relaxed line-clamp-2">
                                            {{ Str::limit($fbSnippetClean, 150) }}
                                        </p>
                                    @endif
                                </div>
                            @endif

                            <!-- Card Footer -->
                            <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/40 flex items-center justify-between gap-2 text-xs font-sans">
                                <a href="{{ route('external.show', $fbPost) }}" class="text-slate-500 hover:text-[#1877F2] font-semibold transition-colors inline-flex items-center gap-1">
                                    <span>Details</span>
                                    <span>&rarr;</span>
                                </a>
                                <a href="{{ $fbPost->source_url ?: route('external.show', $fbPost) }}"
                                   @if($fbPost->source_url) target="_blank" rel="noopener noreferrer" @endif
                                   class="inline-flex items-center gap-1.5 bg-[#1877F2] hover:bg-[#1565D8] text-white font-bold px-3.5 py-2 rounded-xl shadow-xs transition-all">
                                    <svg class="w-3.5 h-3.5 fill-current shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M22.675 0H1.325C.593 0 0 .593 0 1.325v21.351C0 23.407.593 24 1.325 24H12.82v-9.294H9.692v-3.622h3.128V8.413c0-3.1 1.893-4.788 4.659-4.788 1.325 0 2.463.099 2.795.143v3.24l-1.918.001c-1.504 0-1.795.715-1.795 1.763v2.313h3.587l-.467 3.622h-3.12V24h6.116c.73 0 1.323-.593 1.323-1.325V1.325C24 .593 23.407 0 22.675 0z"/>
                                    </svg>
                                    <span>View the Post</span>
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="bg-white rounded-2xl p-6 border border-blue-100 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                    <div class="space-y-1">
                        <h3 class="font-display font-bold text-lg text-ink">
                            UjjainWale Facebook Group &mdash; उज्जैन शहर की स्थानीय चर्चा और अपडेट्स
                        </h3>
                        <p class="font-sans text-xs sm:text-sm text-gray-600 leading-relaxed">
                            Live posts from the UjjainWale community feed appear here automatically once synced in Admin.
                        </p>
                    </div>
                    <a href="{{ $fbGroupUrl }}" target="_blank" rel="noopener noreferrer" class="shrink-0 inline-flex items-center gap-2 text-xs font-sans font-bold text-[#1877F2] bg-blue-50 hover:bg-blue-100 px-4 py-2.5 rounded-xl border border-blue-200 transition-colors">
                        <span>Visit UjjainWale Group</span>
                        <span>&rarr;</span>
                    </a>
                </div>
            @endif
        </section>

        <!-- ============================================== -->
        <!-- STORIES (Ujjain Journal & Stories)             -->
        <!-- ============================================== -->
        @if(isset($stories) && $stories->isNotEmpty())
            <section aria-label="Stories">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between border-b border-gray-200 pb-4 mb-8 gap-4">
                    <div>
                        <span class="text-[#FE3813] font-sans font-bold text-xs tracking-widest uppercase mb-1 inline-flex items-center gap-1.5 bg-red-50 px-3 py-0.5 rounded-full border border-red-200/80">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#FE3813]"></span>
                            Ujjain Journal &amp; Stories &middot; कहानियाँ एवं आलेख
                        </span>
                        <h2 class="font-display font-black text-3xl md:text-4xl text-ink uppercase tracking-tight mt-2">
                            Stories
                        </h2>
                    </div>
                    <a href="{{ route('blog') }}" class="font-sans font-bold text-xs text-[#FE3813] hover:text-[#E02E0D] transition-colors uppercase tracking-widest flex items-center gap-1 self-start sm:self-auto shrink-0">
                        <span>View All Stories</span>
                        <span>&rarr;</span>
                    </a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-6 xl:gap-8">
                    @foreach($stories as $story)
                        @php
                            $storyImg = $story->getFirstMediaUrl('featured_image') ?: ($story->getFirstMediaUrl('cover') ?: $story->getFirstMediaUrl('media'));
                            $storyCat = $story->categories->first()?->name;
                            $storyExcerpt = $story->dek ?: Str::limit(strip_tags($story->body), 115);
                            $storyAuthor = $story->author?->name ?? 'Editorial';
                            $storyDate = $story->published_at?->format('M j, Y') ?? $story->created_at?->format('M j, Y');
                        @endphp
                        <article class="flex flex-col justify-between group">
                            <div>
                                <a href="{{ route('articles.show', $story) }}" class="block aspect-[3/2] bg-gray-100 rounded-2xl overflow-hidden mb-3.5 relative shadow-xs">
                                    @if($storyImg)
                                        <img src="{{ $storyImg }}"
                                             alt="{{ $story->title }}"
                                             loading="lazy"
                                             referrerpolicy="no-referrer"
                                             onerror="if(this.src.includes('/storage/') && !this.src.includes('/storage/app/public/')){ this.src = this.src.replace('/storage/', '/storage/app/public/'); } else { this.onerror=null; this.src='{{ asset('images/ujjain-wale.jpeg') }}'; }"
                                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700 ease-out">
                                    @else
                                        <img src="{{ asset('images/ujjain-wale.jpeg') }}"
                                             alt="{{ $story->title }}"
                                             class="w-full h-full object-cover opacity-85 group-hover:scale-105 transition-transform duration-700 ease-out">
                                    @endif
                                    <div class="absolute inset-0 bg-black/5 group-hover:bg-transparent transition-colors duration-500"></div>
                                </a>

                                @if($storyCat)
                                    <span class="text-[#FE3813] font-sans font-bold text-[11px] tracking-normal mb-1.5 inline-block">
                                        {{ str_replace('उज्जैन>', '', $storyCat) }}
                                    </span>
                                @endif

                                <h3 class="font-display font-bold text-lg lg:text-xl text-ink leading-snug mb-2 group-hover:text-[#FE3813] transition-colors line-clamp-2">
                                    <a href="{{ route('articles.show', $story) }}">{{ $story->title }}</a>
                                </h3>
                                @if($storyExcerpt)
                                    <p class="font-sans text-sm text-gray-600 line-clamp-2 leading-relaxed font-light mb-3">
                                        {{ $storyExcerpt }}
                                    </p>
                                @endif
                            </div>

                            <div class="flex items-center justify-between text-[11px] font-sans text-gray-400 pt-2 border-t border-gray-200/70">
                                <span class="truncate max-w-[160px] font-medium">{{ $storyAuthor }} &middot; {{ $storyDate }}</span>
                                <a href="{{ route('articles.show', $story) }}" class="font-bold text-[#FE3813] hover:text-[#E02E0D] transition-colors shrink-0">
                                    Read &rarr;
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <!-- ============================================== -->
        <!-- 6. LOCAL BUSINESS DIRECTORY SHOWCASE         -->
        <!-- ============================================== -->
        <section aria-label="Business Directory" class="space-y-8">
            <!-- Header Row -->
            <div class="flex flex-col lg:flex-row lg:items-end justify-between border-b border-gray-200 pb-6 gap-6">
                <div class="max-w-2xl">
                    <span class="inline-flex items-center gap-1.5 bg-red-50 border border-red-200/80 text-[#FE3813] px-3 py-0.5 rounded-full text-xs font-sans font-bold tracking-widest uppercase mb-2">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#FE3813]"></span>
                        Ujjain Business Directory &middot; स्थानीय डायरेक्टरी
                    </span>
                    <h2 class="font-display font-black text-3xl md:text-4xl text-ink tracking-tight uppercase leading-tight mt-1">
                        Discover Local Businesses &amp; Services
                    </h2>
                    <p class="font-sans text-sm md:text-base text-gray-600 font-light mt-2 leading-relaxed">
                        Verified guide to trusted local professionals, sweet shops, temples, hotels, clinics, and services across Ujjain.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    <a href="{{ route('directory') }}" class="inline-flex items-center gap-2 bg-white hover:bg-gray-50 text-ink border border-gray-200 font-bold px-5 py-2.5 rounded-xl shadow-2xs transition-all text-xs tracking-wider uppercase font-sans">
                        <span>Explore All</span>
                        <span>&rarr;</span>
                    </a>
                    <a href="{{ route('directory.register') }}" class="inline-flex items-center gap-1.5 bg-[#FE3813] hover:bg-[#E02E0D] text-white font-bold px-5 py-2.5 rounded-xl shadow-sm shadow-red-500/20 transition-all text-xs tracking-wider uppercase font-sans hover:scale-[1.02]">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                        <span>List Business Free</span>
                    </a>
                </div>
            </div>

            <!-- Quick Discovery Tags -->
            <div class="flex items-center gap-2 overflow-x-auto pb-1 scrollbar-none">
                @foreach([
                    ['label' => 'Temples & Pandits', 'search' => 'temple'],
                    ['label' => 'Hotels & Stay', 'search' => 'hotel'],
                    ['label' => 'Food & Sweets', 'search' => 'food'],
                    ['label' => 'Hospitals & Clinics', 'search' => 'hospital'],
                    ['label' => 'IT & Tech Services', 'search' => 'tech'],
                    ['label' => 'Cabs & Travel', 'search' => 'cab'],
                ] as $quickTag)
                    <a href="{{ route('directory', ['search' => $quickTag['search']]) }}" class="px-3.5 py-2 rounded-xl bg-white hover:bg-[#FE3813] hover:text-white hover:border-[#FE3813] text-gray-700 border border-gray-200/90 font-sans text-xs font-semibold transition-all shadow-2xs whitespace-nowrap shrink-0 flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#FE3813]/70"></span>
                        {{ $quickTag['label'] }}
                    </a>
                @endforeach
            </div>

            <!-- Featured Businesses Showcase -->
            @if($featuredBusinesses->isNotEmpty())
                @if($featuredBusinesses->count() === 1)
                    @php
                        $spotBusiness = $featuredBusinesses->first();
                        $spotCover = $spotBusiness->getFirstMediaUrl('cover');
                        $spotLogo = $spotBusiness->getFirstMediaUrl('logo');
                        $spotCat = $spotBusiness->categories->first()?->name ?? 'Verified Business';
                        $spotHood = $spotBusiness->neighborhoods->first()?->name ?? 'Ujjain';
                        $spotPhone = $spotBusiness->phone ? preg_replace('/[^0-9+]/', '', $spotBusiness->phone) : null;
                        $spotAvg = $spotBusiness->reviews_avg_rating ? number_format($spotBusiness->reviews_avg_rating, 1) : '5.0';
                    @endphp
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                        <!-- Spotlight Featured Business Card (7 cols) -->
                        <div class="lg:col-span-7 bg-white rounded-2xl p-6 sm:p-7 border border-gray-200/90 shadow-xs hover:shadow-md transition-all flex flex-col justify-between group">
                            <div class="flex flex-col sm:flex-row gap-5">
                                <!-- Logo / Cover Thumbnail -->
                                <a href="{{ route('directory.show', $spotBusiness) }}" class="w-24 h-24 sm:w-28 sm:h-28 rounded-2xl overflow-hidden border border-gray-100 bg-gray-50 flex items-center justify-center shrink-0 shadow-2xs">
                                    @if($spotCover)
                                        <img src="{{ $spotCover }}" alt="{{ $spotBusiness->name }}" class="w-full h-full object-cover" onerror="if(this.src.includes('/storage/') && !this.src.includes('/storage/app/public/')){ this.src = this.src.replace('/storage/', '/storage/app/public/'); }">
                                    @elseif($spotLogo)
                                        <img src="{{ $spotLogo }}" alt="{{ $spotBusiness->name }}" class="w-full h-full object-contain p-2.5" onerror="if(this.src.includes('/storage/') && !this.src.includes('/storage/app/public/')){ this.src = this.src.replace('/storage/', '/storage/app/public/'); }">
                                    @else
                                        <div class="w-full h-full bg-gradient-to-br from-[#FE3813] to-[#C42B0D] flex items-center justify-center text-white font-extrabold text-2xl">
                                            {{ strtoupper(substr($spotBusiness->name, 0, 2)) }}
                                        </div>
                                    @endif
                                </a>

                                <div class="flex-grow min-w-0">
                                    <div class="flex flex-wrap items-center gap-2 mb-2">
                                        @if($spotBusiness->status === 'claimed' || $spotBusiness->status === 'published')
                                            <span class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full">
                                                <svg class="w-3 h-3 fill-current" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                                Verified
                                            </span>
                                        @endif
                                        <span class="text-[11px] font-semibold text-gray-600 bg-gray-100 px-2.5 py-0.5 rounded-full">
                                            {{ str_replace('>', ' › ', $spotCat) }}
                                        </span>
                                        <span class="inline-flex items-center gap-1 text-xs font-bold text-amber-700 ml-auto">
                                            <svg class="w-3.5 h-3.5 text-amber-500 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                            {{ $spotAvg }}
                                        </span>
                                    </div>

                                    <h3 class="font-display font-bold text-xl sm:text-2xl text-ink group-hover:text-[#FE3813] transition-colors leading-tight mb-1.5">
                                        <a href="{{ route('directory.show', $spotBusiness) }}">{{ $spotBusiness->name }}</a>
                                    </h3>

                                    <p class="font-sans text-xs sm:text-sm text-gray-500 line-clamp-2 leading-relaxed flex items-start gap-1.5">
                                        <svg class="w-4 h-4 text-[#FE3813] shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        <span>{{ $spotBusiness->address ?: $spotHood . ', Ujjain' }}</span>
                                    </p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3 pt-5 mt-5 border-t border-gray-100">
                                <div class="flex items-center gap-2">
                                    @if($spotPhone)
                                        <a href="tel:{{ $spotPhone }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 text-ink font-bold text-xs transition-colors">
                                            <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                            Call Now
                                        </a>
                                    @endif
                                    @if($spotBusiness->lat && $spotBusiness->lng)
                                        <a href="https://www.google.com/maps/dir/?api=1&destination={{ $spotBusiness->lat }},{{ $spotBusiness->lng }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 text-ink font-bold text-xs transition-colors">
                                            Directions
                                        </a>
                                    @endif
                                </div>

                                <a href="{{ route('directory.show', $spotBusiness) }}" class="inline-flex items-center gap-1 text-xs font-bold text-[#FE3813] hover:text-[#E02E0D] transition-colors">
                                    <span>View Full Profile</span>
                                    <span>&rarr;</span>
                                </a>
                            </div>
                        </div>

                        <!-- Grow Your Business Partner Card (5 cols) -->
                        <div class="lg:col-span-5 bg-gradient-to-br from-slate-950 via-gray-900 to-[#1F3A4B] text-white rounded-2xl p-6 sm:p-7 shadow-md flex flex-col justify-between relative overflow-hidden">
                            <div class="absolute -right-10 -top-10 w-40 h-40 rounded-full bg-[#FE3813]/20 blur-2xl pointer-events-none"></div>
                            <div class="relative z-10">
                                <span class="inline-flex items-center gap-1.5 bg-white/10 border border-white/15 text-white/90 text-[10px] font-bold uppercase tracking-widest px-3 py-1 rounded-full mb-3">
                                    For Local Businesses
                                </span>
                                <h3 class="font-display font-black text-xl sm:text-2xl text-white leading-snug mb-2">
                                    Get Discovered Across Ujjain
                                </h3>
                                <p class="font-sans text-xs sm:text-sm text-gray-300 font-light leading-relaxed mb-5">
                                    Add your shop, clinic, hotel, or professional service for free and connect directly via Call, WhatsApp, and Google Maps.
                                </p>
                            </div>
                            <div class="relative z-10 flex flex-wrap items-center gap-3">
                                <a href="{{ route('directory.register') }}" class="inline-flex items-center gap-1.5 bg-[#FE3813] hover:bg-[#E02E0D] text-white font-bold text-xs uppercase tracking-wider px-5 py-2.5 rounded-xl shadow-md transition-all hover:scale-[1.02]">
                                    + List Your Business
                                </a>
                                <a href="{{ route('directory') }}" class="inline-flex items-center gap-1 text-xs font-bold text-gray-200 hover:text-white transition-colors px-2 py-2">
                                    Open Map Directory &rarr;
                                </a>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-{{ min($featuredBusinesses->count(), 4) }} gap-6">
                        @foreach($featuredBusinesses as $business)
                            @php
                                $coverUrl = $business->getFirstMediaUrl('cover');
                                $logoUrl = $business->getFirstMediaUrl('logo');
                                $catName = $business->categories->first()?->name ?? 'Local Business';
                                $hoodName = $business->neighborhoods->first()?->name ?? 'Ujjain';
                                $cleanPhone = $business->phone ? preg_replace('/[^0-9+]/', '', $business->phone) : null;
                                $avgRating = $business->reviews_avg_rating ? number_format($business->reviews_avg_rating, 1) : '5.0';
                            @endphp
                            <div class="bg-white rounded-2xl p-5 border border-gray-200/80 shadow-xs hover:shadow-md hover:border-gray-300/80 transition-all flex flex-col justify-between group">
                                <div>
                                    <div class="flex items-start gap-3.5 mb-3.5">
                                        <a href="{{ route('directory.show', $business) }}" class="w-16 h-16 rounded-xl overflow-hidden border border-gray-100 bg-gray-50 flex items-center justify-center shrink-0">
                                            @if($coverUrl)
                                                <img src="{{ $coverUrl }}" alt="{{ $business->name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" onerror="if(this.src.includes('/storage/') && !this.src.includes('/storage/app/public/')){ this.src = this.src.replace('/storage/', '/storage/app/public/'); }">
                                            @elseif($logoUrl)
                                                <img src="{{ $logoUrl }}" alt="{{ $business->name }}" class="w-full h-full object-contain p-1.5" onerror="if(this.src.includes('/storage/') && !this.src.includes('/storage/app/public/')){ this.src = this.src.replace('/storage/', '/storage/app/public/'); }">
                                            @else
                                                <div class="w-full h-full bg-gradient-to-br from-slate-100 to-gray-200 flex items-center justify-center text-gray-500 font-extrabold text-lg">
                                                    {{ strtoupper(substr($business->name, 0, 2)) }}
                                                </div>
                                            @endif
                                        </a>
                                        <div class="min-w-0 flex-grow">
                                            <div class="flex items-center gap-1.5 mb-1">
                                                <span class="text-[10px] font-bold text-gray-600 bg-gray-100 px-2 py-0.5 rounded-full truncate max-w-[130px]">
                                                    {{ str_replace('>', ' › ', $catName) }}
                                                </span>
                                                <span class="inline-flex items-center gap-0.5 text-[11px] font-bold text-amber-600 ml-auto shrink-0">
                                                    ★ {{ $avgRating }}
                                                </span>
                                            </div>
                                            <h3 class="font-display font-bold text-base sm:text-lg text-ink group-hover:text-[#FE3813] transition-colors line-clamp-1 leading-tight">
                                                <a href="{{ route('directory.show', $business) }}">{{ $business->name }}</a>
                                            </h3>
                                            <span class="text-[11px] text-gray-400 font-medium block mt-0.5 truncate">{{ $hoodName }}</span>
                                        </div>
                                    </div>

                                    <p class="font-sans text-xs text-gray-500 line-clamp-2 leading-relaxed mb-4">
                                        {{ $business->address ?: 'Ujjain, Madhya Pradesh' }}
                                    </p>
                                </div>

                                <div class="flex items-center justify-between pt-3 border-t border-gray-100 text-xs font-sans">
                                    @if($cleanPhone)
                                        <a href="tel:{{ $cleanPhone }}" class="font-semibold text-gray-600 hover:text-ink transition-colors flex items-center gap-1">
                                            <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                            Call
                                        </a>
                                    @else
                                        <span class="text-[11px] text-emerald-700 font-semibold">Verified Listing</span>
                                    @endif

                                    <a href="{{ route('directory.show', $business) }}" class="font-bold text-[#FE3813] hover:text-[#E02E0D] transition-colors">
                                        View Details &rarr;
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            @else
                <div class="bg-gradient-to-r from-slate-950 via-gray-900 to-[#1F3A4B] text-white rounded-2xl p-6 sm:p-8 flex flex-col sm:flex-row items-center justify-between gap-6">
                    <div>
                        <h3 class="font-display font-black text-xl sm:text-2xl text-white mb-1">List Your Business in Ujjain's Directory</h3>
                        <p class="font-sans text-xs sm:text-sm text-gray-300 font-light">Reach thousands of daily readers, locals, and pilgrims across Ujjain.</p>
                    </div>
                    <a href="{{ route('directory.register') }}" class="bg-[#FE3813] hover:bg-[#E02E0D] text-white font-bold text-xs uppercase tracking-wider px-6 py-3 rounded-xl shadow-md transition-all shrink-0">
                        + List Business Free
                    </a>
                </div>
            @endif
        </section>

        </div><!-- End Center Content Column -->

        <!-- Right Skyscraper Ad Rail (Visible on all Desktop/Laptop widths >= 1024px) -->
        <x-side-rail-ads :ad="$rightAd" side="right" />

    </div><!-- End 3-Column Responsive Layout -->
</x-app-layout>
