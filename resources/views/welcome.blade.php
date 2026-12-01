<x-app-layout>
    <!-- Left & Right Gutter Skyscraper Advertisements (Admin Managed) -->
    @if(isset($advertisements))
        <x-side-rail-ads 
            :leftAd="$advertisements->get('left_rail')?->first()" 
            :rightAd="$advertisements->get('right_rail')?->first()" 
        />
    @endif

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
                            <x-article-card :article="$article" variant="hero-split" />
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

    <div class="max-w-7xl mx-auto px-6 md:px-10 pb-24 space-y-16">

        <!-- ============================================== -->
        <!-- 1. ADVERTISEMENT SECTION (विज्ञापन)           -->
        <!-- ============================================== -->
        @php
            $billboardAds = isset($advertisements) ? ($advertisements->get('billboard') ?? collect()) : collect();
            $leftAd = isset($advertisements) ? $advertisements->get('left_rail')?->first() : null;
            $rightAd = isset($advertisements) ? $advertisements->get('right_rail')?->first() : null;
            $sponsorCards = isset($advertisements) ? ($advertisements->get('sponsor_card') ?? collect()) : collect();
            $inFeedAd = isset($advertisements) ? $advertisements->get('in_feed')?->first() : null;
        @endphp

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

                    <!-- Left & Right Featured Advertisements Grid (Dual Showcase) -->
                    @if($leftAd || $rightAd)
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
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

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                    <!-- Main Lead Breaking Story (Left 7 Cols) -->
                    @if($leadStory)
                        <div class="lg:col-span-7">
                            <x-article-card :article="$leadStory" variant="standard" />
                        </div>
                    @endif

                    <!-- Side Breaking Stories (Right 5 Cols) -->
                    <div class="lg:col-span-5 flex flex-col justify-between divide-y divide-gray-100 bg-white rounded-2xl p-5 md:p-6 border border-gray-100 shadow-sm">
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

        <!-- ============================================== -->
        <!-- 2B. STORIES (Ujjain Journal & Stories)         -->
        <!-- ============================================== -->
        @if(isset($stories) && $stories->isNotEmpty())
            <section aria-label="Stories" class="bg-paper rounded-3xl p-6 sm:p-8 md:p-10 border border-newsprint shadow-xs relative overflow-hidden">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between border-b border-gray-200/80 pb-5 mb-8 gap-4">
                    <div>
                        <span class="text-[#FE3813] font-sans font-bold text-[11px] tracking-widest uppercase mb-2 inline-flex items-center gap-1.5 bg-red-50 px-3 py-1 rounded-full border border-red-200/80">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#FE3813]"></span>
                            Ujjain Journal &amp; Stories &middot; कहानियाँ एवं आलेख
                        </span>
                        <h2 class="font-display font-black text-3xl md:text-4xl text-ink uppercase tracking-tight">
                            Stories
                        </h2>
                        <p class="font-sans text-xs sm:text-sm text-gray-500 mt-1 max-w-xl">
                            Explore local stories, cultural reflections, in-depth reports, and the pulse of Ujjain.
                        </p>
                    </div>
                    <a href="{{ route('blog') }}" class="inline-flex items-center gap-1.5 font-sans font-bold text-xs text-white bg-[#FE3813] hover:bg-[#E02E0D] px-5 py-2.5 rounded-full transition-all shadow-sm shadow-red-500/20 hover:scale-105 uppercase tracking-wider self-start sm:self-auto shrink-0">
                        <span>View All Stories</span>
                        <span>&rarr;</span>
                    </a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    @foreach($stories as $story)
                        @php
                            $storyImg = $story->getFirstMediaUrl('featured_image') ?: ($story->getFirstMediaUrl('cover') ?: $story->getFirstMediaUrl('media'));
                            $storyCat = $story->categories->first()?->name;
                            $storyExcerpt = $story->dek ?: Str::limit(strip_tags($story->body), 110);
                            $storyAuthor = $story->author?->name ?? 'Editorial';
                            $storyDate = $story->published_at?->format('M j, Y') ?? $story->created_at?->format('M j, Y');
                        @endphp
                        <article class="bg-white rounded-2xl border border-gray-200/80 overflow-hidden shadow-2xs hover:shadow-md hover:border-gray-300/80 transition-all duration-300 flex flex-col justify-between group">
                            <div>
                                <a href="{{ route('articles.show', $story) }}" class="block aspect-[3/2] bg-gray-100 overflow-hidden relative">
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
                                    <div class="absolute inset-0 bg-gradient-to-t from-black/25 via-transparent to-transparent opacity-60 group-hover:opacity-30 transition-opacity"></div>
                                    @if($storyCat)
                                        <span class="absolute top-3 left-3 bg-white/95 backdrop-blur-xs text-ink font-sans font-bold text-[10px] px-2.5 py-0.5 rounded-full shadow-xs border border-gray-200/80">
                                            {{ str_replace('उज्जैन>', '', $storyCat) }}
                                        </span>
                                    @endif
                                </a>

                                <div class="p-5 pb-3">
                                    <h3 class="font-display font-bold text-lg text-ink leading-snug mb-2 group-hover:text-[#FE3813] transition-colors line-clamp-2">
                                        <a href="{{ route('articles.show', $story) }}">{{ $story->title }}</a>
                                    </h3>
                                    @if($storyExcerpt)
                                        <p class="font-sans text-xs text-gray-600 line-clamp-2 leading-relaxed font-light">
                                            {{ $storyExcerpt }}
                                        </p>
                                    @endif
                                </div>
                            </div>

                            <div class="px-5 py-3.5 border-t border-gray-100 flex items-center justify-between text-[11px] font-sans text-gray-500">
                                <span class="truncate max-w-[140px]">{{ $storyAuthor }} &middot; {{ $storyDate }}</span>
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
        <!-- 3. CATEGORY 1 (Curated Featured Category)     -->
        <!-- ============================================== -->
        @if($category1 && $category1->feedItems->isNotEmpty())
            @php
                $cat1Name = str_replace('उज्जैन>', '', $category1->name);
            @endphp
            <section aria-label="{{ $cat1Name }}">
                <div class="flex items-end justify-between border-b border-gray-200 pb-4 mb-8">
                    <div>
                        <span class="text-gray-700 font-sans font-bold text-xs tracking-widest uppercase mb-1 inline-flex items-center gap-1.5 bg-gray-50 px-3 py-0.5 rounded-full border border-gray-200">
                            Featured Category
                        </span>
                        <h2 class="font-display font-black text-3xl md:text-4xl text-ink uppercase tracking-tight mt-2">
                            {{ $cat1Name }}
                        </h2>
                    </div>
                    <a href="{{ route('categories.show', $category1) }}" class="font-sans font-bold text-xs text-gray-600 hover:text-ink transition-colors uppercase tracking-widest">
                        View All in {{ $cat1Name }} &rarr;
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    @foreach($category1->feedItems->take(4) as $article)
                        <x-article-card :article="$article" variant="standard" />
                    @endforeach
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
        <!-- 4. CATEGORY 2 (Curated Featured Category)     -->
        <!-- ============================================== -->
        @if($category2 && $category2->feedItems->isNotEmpty())
            @php
                $cat2Name = str_replace('उज्जैन>', '', $category2->name);
            @endphp
            <section aria-label="{{ $cat2Name }}">
                <div class="flex items-end justify-between border-b border-gray-200 pb-4 mb-8">
                    <div>
                        <span class="text-gray-700 font-sans font-bold text-xs tracking-widest uppercase mb-1 inline-flex items-center gap-1.5 bg-gray-50 px-3 py-0.5 rounded-full border border-gray-200">
                            Spotlight
                        </span>
                        <h2 class="font-display font-black text-3xl md:text-4xl text-ink uppercase tracking-tight mt-2">
                            {{ $cat2Name }}
                        </h2>
                    </div>
                    <a href="{{ route('categories.show', $category2) }}" class="font-sans font-bold text-xs text-gray-600 hover:text-ink transition-colors uppercase tracking-widest">
                        View All in {{ $cat2Name }} &rarr;
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    @foreach($category2->feedItems->take(4) as $article)
                        <x-article-card :article="$article" variant="standard" />
                    @endforeach
                </div>
            </section>
        @endif

        <!-- ============================================== -->
        <!-- 5. CATEGORY 3 (Curated Featured Category)     -->
        <!-- ============================================== -->
        @if($category3 && $category3->feedItems->isNotEmpty())
            @php
                $cat3Name = str_replace('उज्जैन>', '', $category3->name);
            @endphp
            <section aria-label="{{ $cat3Name }}">
                <div class="flex items-end justify-between border-b border-gray-200 pb-4 mb-8">
                    <div>
                        <span class="text-gray-700 font-sans font-bold text-xs tracking-widest uppercase mb-1 inline-flex items-center gap-1.5 bg-gray-50 px-3 py-0.5 rounded-full border border-gray-200">
                            Culture &amp; Life
                        </span>
                        <h2 class="font-display font-black text-3xl md:text-4xl text-ink uppercase tracking-tight mt-2">
                            {{ $cat3Name }}
                        </h2>
                    </div>
                    <a href="{{ route('categories.show', $category3) }}" class="font-sans font-bold text-xs text-gray-600 hover:text-ink transition-colors uppercase tracking-widest">
                        View All in {{ $cat3Name }} &rarr;
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    @foreach($category3->feedItems->take(4) as $article)
                        <x-article-card :article="$article" variant="standard" />
                    @endforeach
                </div>
            </section>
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

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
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
                                        {{ $headline->original_snippet }}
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
        <!-- 6. LOCAL BUSINESS DIRECTORY SHOWCASE         -->
        <!-- ============================================== -->
        <section aria-label="Business Directory" class="bg-gradient-to-br from-slate-50 via-white to-red-50/20 rounded-3xl p-8 md:p-12 border border-slate-200/90 shadow-sm relative overflow-hidden">
            <!-- Decorative Background Watermark -->
            <div class="absolute -right-12 -bottom-12 opacity-5 pointer-events-none select-none font-display font-black text-9xl text-slate-900 uppercase">
                Directory
            </div>

            <div class="max-w-4xl mb-10 relative z-10">
                <span class="inline-flex items-center gap-2 bg-[#FE3813]/10 border border-[#FE3813]/25 text-[#FE3813] px-4 py-1.5 rounded-full text-xs font-sans font-black tracking-widest uppercase mb-3 shadow-sm">
                    <span>★</span> Ujjain Business Directory &middot; स्थानीय डायरेक्टरी
                </span>
                <h2 class="font-display font-black text-3xl md:text-5xl text-ink tracking-tight uppercase leading-none mb-3">
                    Discover Local Businesses &amp; Services
                </h2>
                <p class="font-sans text-base md:text-lg text-gray-700 font-light max-w-2xl">
                    Your complete verified guide to famous sweet shops, temples, pandits, hotels, dharamshalas, doctors, transport, and commercial services across Ujjain.
                </p>
            </div>

            <!-- Quick Category Tags -->
            <div class="flex flex-wrap gap-2 mb-10 relative z-10">
                <a href="{{ route('directory') }}" class="px-4 py-2 rounded-full bg-white hover:bg-[#FE3813] hover:text-white text-ink border border-slate-200 font-sans text-xs font-bold transition-all shadow-sm">
                    🛕 Temples &amp; Pandits
                </a>
                <a href="{{ route('directory') }}" class="px-4 py-2 rounded-full bg-white hover:bg-[#FE3813] hover:text-white text-ink border border-slate-200 font-sans text-xs font-bold transition-all shadow-sm">
                    🏨 Hotels &amp; Dharamshala
                </a>
                <a href="{{ route('directory') }}" class="px-4 py-2 rounded-full bg-white hover:bg-[#FE3813] hover:text-white text-ink border border-slate-200 font-sans text-xs font-bold transition-all shadow-sm">
                    🍽️ Sweets &amp; Restaurants
                </a>
                <a href="{{ route('directory') }}" class="px-4 py-2 rounded-full bg-white hover:bg-[#FE3813] hover:text-white text-ink border border-slate-200 font-sans text-xs font-bold transition-all shadow-sm">
                    🏥 Hospitals &amp; Clinics
                </a>
                <a href="{{ route('directory') }}" class="px-4 py-2 rounded-full bg-white hover:bg-[#FE3813] hover:text-white text-ink border border-slate-200 font-sans text-xs font-bold transition-all shadow-sm">
                    🚗 Cabs &amp; Transport
                </a>
            </div>

            <!-- Featured Businesses Grid -->
            @if($featuredBusinesses->isNotEmpty())
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-12 relative z-10">
                    @foreach($featuredBusinesses as $business)
                        @php
                            $coverUrl = $business->getFirstMediaUrl('cover');
                            $catName = $business->categories->first()?->name ?? 'Local Business';
                        @endphp
                        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs hover:shadow-md hover:border-slate-300 transition-all flex flex-col justify-between group">
                            <div>
                                @if($coverUrl)
                                    <div class="w-full h-32 rounded-xl overflow-hidden mb-3 bg-gray-100">
                                        <img src="{{ $coverUrl }}" alt="{{ $business->name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                                    </div>
                                @endif
                                <span class="text-[10px] font-sans font-bold text-gray-700 bg-slate-50 border border-slate-200 px-2 py-0.5 rounded-full uppercase tracking-wider mb-2 inline-block">
                                    {{ $catName }}
                                </span>
                                <h3 class="font-display font-bold text-lg text-ink group-hover:text-[#FE3813] transition-colors line-clamp-1 leading-tight mb-1">
                                    {{ $business->name }}
                                </h3>
                                <p class="font-sans text-xs text-gray-500 line-clamp-2 font-light mb-3">
                                    {{ $business->address }}
                                </p>
                            </div>

                            <a href="{{ route('directory.show', $business) }}" class="inline-flex items-center justify-between text-xs font-sans font-bold text-[#FE3813] hover:text-[#E02E0D] pt-3 border-t border-gray-100 transition-colors">
                                <span>View Details</span>
                                <span>&rarr;</span>
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif

            <!-- Direct Links / CTAs -->
            <div class="flex flex-col sm:flex-row items-center justify-between gap-6 pt-6 border-t-2 border-slate-200/80 relative z-10">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-[#FE3813]/15 text-[#FE3813] flex items-center justify-center font-bold text-lg border border-[#FE3813]/30">
                        📍
                    </div>
                    <div>
                        <h4 class="font-sans font-bold text-sm text-ink">Own a business or service in Ujjain?</h4>
                        <p class="font-sans text-xs text-gray-600">List your shop, clinic, or service in the verified Ujjain city directory.</p>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row items-center gap-3 w-full sm:w-auto">
                    <a href="{{ route('directory') }}" class="w-full sm:w-auto text-center bg-ink hover:bg-gray-800 text-white font-black px-6 py-3 rounded-full shadow-sm transition-all text-xs tracking-wider uppercase font-sans">
                        Browse All Businesses &rarr;
                    </a>
                    <a href="{{ route('directory.register') }}" class="w-full sm:w-auto text-center bg-[#FE3813] hover:bg-[#E02E0D] text-white font-black px-6 py-3 rounded-full shadow-md shadow-red-500/25 transition-all text-xs tracking-wider uppercase font-sans hover:shadow-lg hover:-translate-y-0.5">
                        + List Business Free
                    </a>
                </div>
            </div>
        </section>

    </div>
</x-app-layout>
