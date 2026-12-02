@props(['ad' => null, 'side' => 'left'])

@if($ad && $ad->is_active)
    @php
        $imgUrl = $ad->getBannerImageUrl();
    @endphp
    <aside x-data="{ open: true }"
           x-show="open"
           x-transition:leave="transition ease-in duration-200"
           x-transition:leave-start="opacity-100 scale-100"
           x-transition:leave-end="opacity-0 scale-95"
           class="hidden lg:block w-48 xl:w-56 2xl:w-64 shrink-0 sticky top-28 select-none group"
           aria-label="{{ ucfirst($side) }} Skyscraper Advertisement">

        <div class="max-h-[calc(100vh-8.5rem)] overflow-y-auto scrollbar-none bg-white rounded-3xl border border-slate-200/90 shadow-sm hover:shadow-md transition-all p-4 relative flex flex-col justify-between">
            <!-- Header bar with dismiss button -->
            <div class="flex items-center justify-between pb-2.5 mb-3 border-b border-slate-100 text-[10px] font-sans font-bold text-[#FE3813] uppercase tracking-wider">
                <span class="inline-flex items-center gap-1.5 bg-red-50 border border-red-100 px-2.5 py-0.5 rounded-full">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#FE3813]"></span>
                    {{ $ad->badge_text ?: 'Ad · विज्ञापन' }}
                </span>
                <button type="button" @click="open = false" title="विज्ञापन बंद करें" class="text-gray-400 hover:text-ink hover:bg-gray-100 rounded-full w-5 h-5 flex items-center justify-center text-sm font-bold transition-colors shrink-0">
                    &times;
                </button>
            </div>

            @if($ad->ad_code)
                <div class="ad-code-container text-xs flex-grow flex items-center justify-center overflow-hidden">
                    {!! $ad->ad_code !!}
                </div>
            @else
                <!-- Body Content -->
                <div class="flex flex-col items-center text-center flex-grow justify-start">
                    @if($imgUrl)
                        <div class="w-full h-32 xl:h-36 rounded-2xl overflow-hidden mb-3 bg-gray-100 border border-slate-100 shadow-2xs">
                            <img src="{{ $imgUrl }}"
                                 alt="{{ $ad->title }}"
                                 referrerpolicy="no-referrer"
                                 onerror="if(this.src.includes('/storage/') && !this.src.includes('/storage/app/public/')){ this.src = this.src.replace('/storage/', '/storage/app/public/'); }"
                                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                        </div>
                    @elseif($ad->icon)
                        <div class="w-14 h-14 xl:w-16 xl:h-16 rounded-2xl bg-red-50 border border-red-100 flex items-center justify-center text-2xl xl:text-3xl shadow-2xs mb-3">
                            {{ $ad->icon }}
                        </div>
                    @endif

                    <h4 class="font-display font-black text-base xl:text-lg text-ink leading-snug tracking-tight">
                        {{ $ad->title }}
                    </h4>

                    @if($ad->subtitle)
                        <span class="text-[11px] font-bold text-gray-600 bg-slate-50 px-2.5 py-0.5 rounded-full border border-slate-200/80 my-2 inline-block">
                            {{ $ad->subtitle }}
                        </span>
                    @endif

                    @if($ad->description)
                        <p class="font-sans text-xs text-gray-600 font-normal leading-relaxed mb-3 line-clamp-4">
                            {{ $ad->description }}
                        </p>
                    @endif

                    <!-- Rating Trust Pill -->
                    <div class="mb-3 py-1 px-2.5 bg-amber-50/70 rounded-xl border border-amber-200/60 inline-flex items-center gap-1 text-[11px] font-sans font-bold text-gray-700">
                        <span class="text-amber-500">★★★★★</span>
                        <span>4.9</span>
                    </div>
                </div>

                <!-- Bottom CTA & Helpline -->
                <div class="pt-3 border-t border-slate-100 space-y-2.5">
                    @if($ad->phone)
                        <div class="bg-slate-50 rounded-xl p-2 border border-slate-100 text-center">
                            <span class="text-[9px] font-sans font-bold text-gray-400 uppercase tracking-widest block">Helpline</span>
                            <a href="tel:{{ $ad->phone }}" class="text-xs xl:text-sm font-black font-mono text-ink hover:text-[#FE3813] block tracking-tight mt-0.5 transition-colors">
                                {{ $ad->phone }}
                            </a>
                        </div>
                    @endif

                    @if($ad->cta_url && $ad->cta_text)
                        <a href="{{ $ad->cta_url }}" class="w-full text-center bg-[#FE3813] hover:bg-[#E02E0D] text-white font-bold text-xs uppercase tracking-wider py-2.5 px-3 rounded-xl shadow-sm shadow-red-500/20 transition-all hover:scale-[1.02] font-sans block">
                            {{ $ad->cta_text }} &rarr;
                        </a>
                    @endif
                </div>
            @endif
        </div>
    </aside>
@endif
