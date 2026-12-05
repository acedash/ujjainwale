<x-app-layout title="Trending News">
    <div class="bg-paper border-b border-newsprint py-12 md:py-16 px-6">
        <div class="max-w-7xl mx-auto text-center">
            <span class="text-[#FE3813] font-sans font-bold text-xs tracking-widest uppercase mb-3 inline-flex items-center gap-1.5 bg-red-50 px-3.5 py-1 rounded-full border border-red-200/80">
                <span class="w-1.5 h-1.5 rounded-full bg-[#FE3813]"></span>
                Live News Aggregator &middot; ताज़ा सुर्खियां
            </span>
            <h1 class="font-display font-black text-4xl md:text-6xl text-ink tracking-tight mb-4">Trending News</h1>
            <p class="font-sans text-gray-500 max-w-xl mx-auto text-base md:text-lg">
                Real-time news and verified local updates across Ujjain, Malwa, and surrounding regions.
            </p>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-6 md:px-10 py-10 md:py-16">
        <!-- Category Filter Pills -->
        @if(isset($categories) && $categories->isNotEmpty())
            <div class="flex items-center gap-2 overflow-x-auto pb-4 mb-8 border-b border-gray-200 scrollbar-none">
                <a href="{{ route('external.index') }}" 
                   class="px-4 py-2 rounded-full font-sans text-xs uppercase tracking-wider font-bold transition-colors whitespace-nowrap {{ !request('category') && !request('source') ? 'bg-ink text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                    All News
                </a>
                <a href="{{ route('external.index', ['source' => 'facebook']) }}" 
                   class="px-4 py-2 rounded-full font-sans text-xs uppercase tracking-wider font-bold transition-colors whitespace-nowrap {{ request('source') === 'facebook' ? 'bg-[#1877F2] text-white shadow-sm' : 'bg-blue-50 text-[#1877F2] hover:bg-blue-100 border border-blue-200' }}">
                    Ujjainwale FB
                </a>
                @foreach($categories as $category)
                    <a href="{{ route('external.index', ['category' => $category->slug]) }}" 
                       class="px-4 py-2 rounded-full font-sans text-xs tracking-normal font-bold transition-colors whitespace-nowrap {{ request('category') === $category->slug ? 'bg-[#FE3813] text-white shadow-sm' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                        {{ $category->name }}
                        @if($category->slug === 'ujjain-news')
                            <span class="ml-1 text-[9px] bg-red-600 text-white font-bold px-1.5 py-0.2 rounded uppercase">Ujjain</span>
                        @endif
                    </a>
                @endforeach
            </div>
        @endif

        @if($headlines->count())
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                @foreach($headlines as $headline)
                    <div class="bg-white p-6 border border-gray-100 rounded-2xl shadow-sm hover:shadow-md transition-shadow flex flex-col justify-between group">
                        <div>
                            <div data-headline-media class="h-48 -mx-6 -mt-6 mb-5 overflow-hidden rounded-t-2xl {{ $headline->thumbnail_url ? 'bg-gray-100' : 'bg-white border-b border-gray-100' }}">
                                @if($headline->thumbnail_url)
                                    <img src="{{ $headline->thumbnail_url }}" 
                                         alt="{{ $headline->title }}"
                                         referrerpolicy="no-referrer"
                                         loading="lazy"
                                         onerror="if(this.src.includes('/storage/') && !this.src.includes('/storage/app/public/')){ this.src = this.src.replace('/storage/', '/storage/app/public/'); } else { this.onerror=null; this.className='w-full h-full object-contain p-6 bg-white'; this.src='{{ asset('images/ujjain-wale.jpeg') }}'; }"
                                         class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                                @else
                                    <img src="{{ asset('images/ujjain-wale.jpeg') }}" 
                                         alt="{{ $headline->title }}"
                                         loading="lazy"
                                         class="w-full h-full object-contain p-6 bg-white">
                                @endif
                            </div>

                            <div class="flex items-center gap-2 mb-2.5 flex-wrap">
                                <span class="text-[10px] font-sans font-black text-blue-900 bg-blue-50 px-2 py-0.5 rounded border border-blue-200 uppercase tracking-wider">
                                    {{ $headline->newsSource->name ?? 'Live' }}
                                </span>
                                @if($headline->categories->isNotEmpty())
                                    @foreach($headline->categories->take(2) as $hCat)
                                        <span class="text-[10px] font-sans font-bold text-amber-900 bg-amber-50 px-2 py-0.5 rounded border border-amber-200">
                                            {{ $hCat->name }}
                                        </span>
                                    @endforeach
                                @endif
                            </div>

                            @php
                                $itemTitleClean = trim((string) $headline->title);
                                $itemSnippetClean = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $headline->original_snippet)) ?? '');
                                $itemPrefix = mb_substr($itemTitleClean, 0, min(18, mb_strlen($itemTitleClean)));
                                $itemIsContinuation = $itemSnippetClean !== '' && $itemPrefix !== '' && str_starts_with($itemSnippetClean, $itemPrefix);
                                $itemDisplayTitle = ($itemIsContinuation && mb_strlen($itemSnippetClean) <= 95) ? $itemSnippetClean : $itemTitleClean;
                                $itemShowExcerpt = $itemSnippetClean !== ''
                                    && $itemSnippetClean !== $itemDisplayTitle
                                    && ! ($itemIsContinuation && mb_strlen($itemSnippetClean) <= 95);
                            @endphp
                            <h3 class="font-display font-bold text-xl text-ink leading-snug mb-3 group-hover:text-amber-800 transition-colors">
                                <a href="{{ route('external.show', $headline->id) }}">
                                    {{ $itemDisplayTitle }}
                                </a>
                            </h3>
                            @if($itemShowExcerpt)
                                <p class="font-sans text-sm text-gray-500 mb-4 line-clamp-3 leading-relaxed">
                                    {{ Str::limit($itemSnippetClean, 150) }}
                                </p>
                            @endif
                        </div>

                        <div class="flex items-center justify-between pt-4 border-t border-gray-100 text-xs font-sans text-gray-400 gap-2">
                            <span class="truncate">
                                @if($headline->author_name)
                                    <span class="font-semibold text-gray-600">{{ $headline->author_name }}</span>
                                    <span>&middot;</span>
                                @endif
                                {{ $headline->published_at ? $headline->published_at->diffForHumans() : $headline->fetched_at?->diffForHumans() }}
                            </span>
                            @if($headline->isFacebookPost())
                                <a href="{{ $headline->source_url ?: route('external.show', $headline->id) }}"
                                   @if($headline->source_url) target="_blank" rel="noopener noreferrer" @endif
                                   class="shrink-0 inline-flex items-center gap-1.5 bg-[#1877F2] hover:bg-[#1565D8] text-white font-bold px-3 py-1.5 rounded-xl shadow-xs transition-all">
                                    <svg class="w-3 h-3 fill-current shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M22.675 0H1.325C.593 0 0 .593 0 1.325v21.351C0 23.407.593 24 1.325 24H12.82v-9.294H9.692v-3.622h3.128V8.413c0-3.1 1.893-4.788 4.659-4.788 1.325 0 2.463.099 2.795.143v3.24l-1.918.001c-1.504 0-1.795.715-1.795 1.763v2.313h3.587l-.467 3.622h-3.12V24h6.116c.73 0 1.323-.593 1.323-1.325V1.325C24 .593 23.407 0 22.675 0z"/>
                                    </svg>
                                    <span>View the Post</span>
                                </a>
                            @else
                                <a href="{{ route('external.show', $headline->id) }}" class="shrink-0 font-bold text-amber-800 hover:text-amber-900">
                                    Read Story &rarr;
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
            
            <div class="mt-12">
                {{ $headlines->links() }}
            </div>
        @else
            <div class="text-center py-24">
                <p class="text-xl text-gray-500">No headlines found in this category.</p>
                @if(request('category'))
                    <a href="{{ route('external.index') }}" class="inline-block mt-4 text-sm font-bold text-amber-800 hover:underline">
                        &larr; View All News
                    </a>
                @endif
            </div>
        @endif
    </div>
</x-app-layout>
