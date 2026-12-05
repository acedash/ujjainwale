@php
    $sourceName = $headline->newsSource?->name ?? 'News Source';
    $publishedAt = $headline->published_at ?? $headline->fetched_at;
    $publishedDate = $publishedAt?->format('M j, Y') ?? 'Recent';
    $publishedRelative = $publishedAt?->diffForHumans();
    $firstCategory = $headline->categories->first();
    $shareUrl = urlencode(url()->current());
    $shareText = urlencode($headline->title . ' - Read on Ujjain734: ');
@endphp

<x-app-layout :title="$headline->title" :description="$headline->ai_summary ?: Str::limit(strip_tags($headline->original_snippet), 160)" :image="$headline->thumbnail_url">
    <div class="bg-gray-50/70 min-h-screen pb-24 font-sans">

        <!-- Breadcrumbs Navigation -->
        <nav class="bg-white border-b border-gray-100 py-4">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <ol class="flex items-center flex-wrap gap-2 text-sm sm:text-base text-gray-500">
                    <li>
                        <a href="{{ route('home') }}" class="hover:text-[#FE3813] transition-colors flex items-center gap-1.5 font-medium">
                            <svg class="w-4.5 h-4.5 sm:w-5 sm:h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                            Home
                        </a>
                    </li>
                    <li class="text-gray-300">/</li>
                    <li>
                        <a href="{{ route('external.index') }}" class="hover:text-[#FE3813] transition-colors font-medium">
                            Live News
                        </a>
                    </li>
                    @if($firstCategory)
                        <li class="text-gray-300">/</li>
                        <li>
                            <a href="{{ route('external.index', ['category' => $firstCategory->slug]) }}" class="hover:text-[#FE3813] transition-colors font-medium text-gray-600">
                                {{ str_replace('उज्जैन>', '', $firstCategory->name) }}
                            </a>
                        </li>
                    @endif
                    <li class="text-gray-300">/</li>
                    <li class="font-semibold text-ink truncate max-w-[200px] sm:max-w-md">
                        {{ $headline->title }}
                    </li>
                </ol>
            </div>
        </nav>

        <!-- Main News Container -->
        <article class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 md:pt-10">

            <!-- 2-Column Editorial Layout -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-start">

                <!-- Left / Main News Column (8 Cols) -->
                <div class="lg:col-span-8 space-y-8">

                    <!-- Left-Aligned News Header -->
                    <header class="text-left">
                        <div class="flex flex-wrap items-center gap-2 mb-4">
                            <span class="inline-flex items-center gap-1.5 bg-red-50 text-[#FE3813] border border-red-200/80 px-3 py-1 rounded-full text-[11px] font-bold tracking-widest uppercase">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#FE3813] animate-pulse"></span>
                                Live &middot; {{ $sourceName }}
                            </span>

                            @foreach($headline->categories->take(3) as $cat)
                                <a href="{{ route('external.index', ['category' => $cat->slug]) }}" class="bg-white hover:bg-gray-100 text-gray-700 border border-gray-200 px-3 py-1 rounded-full text-xs font-semibold transition-colors">
                                    {{ str_replace('उज्जैन>', '', $cat->name) }}
                                </a>
                            @endforeach
                        </div>

                        <h1 class="font-display font-black text-3xl sm:text-4xl md:text-5xl text-ink leading-snug sm:leading-[1.32] tracking-tight mb-5">
                            {{ $headline->title }}
                        </h1>

                        <!-- Meta & Share Strip -->
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 py-4 border-y border-gray-200/80">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-full bg-slate-900 text-white font-bold text-sm flex items-center justify-center shadow-2xs shrink-0 uppercase">
                                    {{ mb_substr($headline->author_name ?: $sourceName, 0, 1) }}
                                </div>
                                <div>
                                    <div class="font-bold text-sm text-ink flex items-center gap-1.5 flex-wrap">
                                        <span>{{ $headline->author_name ?: $sourceName }}</span>
                                        @if($headline->author_name)
                                            <span class="text-[10px] font-bold text-[#1877F2] bg-blue-50 px-2 py-0.5 rounded-full border border-blue-200/70">{{ $sourceName }}</span>
                                        @else
                                            <span class="text-[10px] font-bold text-gray-500 bg-gray-100 px-2 py-0.5 rounded-full border border-gray-200/70">Reported</span>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-2 text-xs text-gray-500 font-medium">
                                        <span>{{ $publishedDate }}</span>
                                        @if($publishedRelative)
                                            <span>&middot;</span>
                                            <span>{{ $publishedRelative }}</span>
                                        @endif
                                        <span>&middot;</span>
                                        <span>{{ $headline->reading_time }} min read</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Quick Share Actions -->
                            <div class="flex flex-wrap items-center gap-2" x-data="{ copied: false }">
                                <a href="https://wa.me/?text={{ $shareText }}{{ $shareUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#25D366] hover:bg-[#20ba5a] text-white text-xs font-bold transition-all shadow-2xs">
                                    <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981z"/></svg>
                                    <span>WhatsApp</span>
                                </a>

                                <a href="https://www.facebook.com/sharer/sharer.php?u={{ $shareUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#1877F2] hover:bg-[#166FE5] text-white text-xs font-bold transition-all shadow-2xs">
                                    <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                                    <span>Facebook</span>
                                </a>

                                <div class="relative">
                                    <button type="button" @click="navigator.clipboard.writeText(window.location.href); copied = true; setTimeout(() => copied = false, 2000);" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-gray-100 text-ink border border-gray-200 text-xs font-bold transition-colors shadow-2xs">
                                        <svg class="w-3.5 h-3.5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                        <span>Copy Link</span>
                                    </button>
                                    <div x-show="copied" x-transition.opacity style="display:none;" class="absolute bottom-full mb-2 left-1/2 -translate-x-1/2 bg-ink text-white text-[11px] font-semibold px-2.5 py-1 rounded-lg whitespace-nowrap shadow-md">
                                        Link copied!
                                    </div>
                                </div>
                            </div>
                        </div>
                    </header>

                    <!-- Official Facebook Embedded Post OR Clean News Image -->
                    @if($headline->facebook_embed_src)
                        <div class="bg-white rounded-3xl p-4 sm:p-6 border border-blue-200/80 shadow-xs flex justify-center">
                            <iframe src="{{ $headline->facebook_embed_src }}"
                                    title="{{ $headline->title }}"
                                    class="w-full max-w-[540px] border-0 overflow-hidden rounded-xl"
                                    height="520"
                                    scrolling="no"
                                    frameborder="0"
                                    allowfullscreen="true"
                                    loading="lazy"
                                    allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share"></iframe>
                        </div>
                    @elseif($headline->thumbnail_url)
                        <figure class="rounded-3xl overflow-hidden bg-gray-100 border border-gray-200/80 shadow-md">
                            <img src="{{ $headline->thumbnail_url }}"
                                 alt="{{ $headline->title }}"
                                 referrerpolicy="no-referrer"
                                 onerror="if(this.src.includes('/storage/') && !this.src.includes('/storage/app/public/')){ this.src = this.src.replace('/storage/', '/storage/app/public/'); } else { this.onerror=null; this.closest('figure').style.display='none'; }"
                                 class="w-full max-h-[480px] object-cover">
                            <figcaption class="bg-white px-5 py-2.5 text-[11px] text-gray-500 font-medium border-t border-gray-100 flex items-center justify-between">
                                <span>Visual courtesy: {{ $sourceName }}</span>
                                <span class="text-gray-400">Ujjain734 Live Desk</span>
                            </figcaption>
                        </figure>
                    @endif

                    <!-- News Briefing Content Card -->
                    <div class="bg-white rounded-3xl p-6 sm:p-10 md:p-12 border border-gray-200/70 shadow-xs">
                        @if($headline->ai_summary)
                            <div class="mb-8 p-5 sm:p-6 rounded-2xl bg-red-50/60 border border-red-200/70 relative">
                                <div class="flex items-center gap-2 text-[#FE3813] mb-2">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                    <span class="font-sans font-bold text-xs uppercase tracking-widest">Quick Summary &middot; मुख्य बिंदु</span>
                                </div>
                                <p class="font-sans font-medium text-base sm:text-lg text-ink leading-relaxed m-0">
                                    {{ $headline->ai_summary }}
                                </p>
                            </div>
                        @endif

                        @if($headline->formatted_snippet)
                            <div class="article-prose max-w-none">
                                {!! $headline->formatted_snippet !!}
                            </div>

                            @if($headline->is_snippet_truncated)
                                <div class="mt-6 p-4 rounded-2xl bg-slate-50 border border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <p class="font-sans text-xs sm:text-sm text-gray-600 m-0 leading-relaxed">
                                        <span class="font-bold text-ink">Brief Summary &middot; संक्षिप्त अंश:</span>
                                        Full report is hosted directly on {{ $sourceName }}.
                                    </p>
                                    <a href="{{ $headline->source_url }}" target="_blank" rel="noopener noreferrer" class="shrink-0 inline-flex items-center gap-1.5 text-xs font-bold text-[#FE3813] hover:text-[#E02E0D] transition-colors">
                                        <span>Read Full Story on {{ $sourceName }}</span>
                                        <span>&#8599;</span>
                                    </a>
                                </div>
                            @endif
                        @else
                            <p class="font-sans text-base text-gray-600 leading-relaxed">
                                Full coverage of this report is published directly by {{ $sourceName }}. Click below to view the complete original article.
                            </p>
                        @endif

                        <!-- Publisher Attribution & CTA Footer -->
                        <div class="mt-10 pt-8 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div>
                                <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400 block">Original Source</span>
                                <span class="text-sm font-bold text-ink">Reported by {{ $sourceName }}</span>
                            </div>

                            <div class="flex flex-wrap items-center gap-3">
                                <a href="{{ route('external.index') }}" class="px-4 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-ink font-bold text-xs transition-colors">
                                    &larr; All Live News
                                </a>
                                @if($headline->isFacebookPost())
                                    <a href="{{ $headline->source_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 font-sans text-xs sm:text-sm font-bold text-white bg-[#1877F2] hover:bg-[#1565D8] transition-all shadow-md shadow-blue-500/20 hover:scale-[1.02] py-3 px-6 rounded-xl">
                                        <svg class="w-4 h-4 fill-current shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M22.675 0H1.325C.593 0 0 .593 0 1.325v21.351C0 23.407.593 24 1.325 24H12.82v-9.294H9.692v-3.622h3.128V8.413c0-3.1 1.893-4.788 4.659-4.788 1.325 0 2.463.099 2.795.143v3.24l-1.918.001c-1.504 0-1.795.715-1.795 1.763v2.313h3.587l-.467 3.622h-3.12V24h6.116c.73 0 1.323-.593 1.323-1.325V1.325C24 .593 23.407 0 22.675 0z"/>
                                        </svg>
                                        <span>View the Post</span>
                                    </a>
                                @else
                                    <a href="{{ $headline->source_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 font-sans text-xs sm:text-sm font-bold text-white bg-[#FE3813] hover:bg-[#E02E0D] transition-all shadow-md shadow-red-500/20 hover:scale-[1.02] py-3 px-6 rounded-xl">
                                        <span>Read on {{ $sourceName }}</span>
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>

                </div>

                <!-- Right Sidebar (4 Cols) -->
                <aside class="lg:col-span-4 space-y-6">

                    <!-- More Ujjain News -->
                    @if(isset($relatedHeadlines) && $relatedHeadlines->isNotEmpty())
                        <div class="bg-white rounded-3xl p-6 border border-gray-200/70 shadow-xs">
                            <div class="flex items-center justify-between pb-3 mb-5 border-b border-gray-100">
                                <h3 class="font-display font-bold text-xl text-ink flex items-center gap-2">
                                    <span class="w-1.5 h-5 bg-[#FE3813] rounded-full inline-block"></span>
                                    More Live News
                                </h3>
                                <a href="{{ route('external.index') }}" class="text-sm font-bold text-[#FE3813] hover:underline">All &rarr;</a>
                            </div>

                            <div class="space-y-4 divide-y divide-gray-100">
                                @foreach($relatedHeadlines as $rel)
                                    @php
                                        $relSource = $rel->newsSource?->name ?? 'News';
                                        $relTime = ($rel->published_at ?? $rel->fetched_at)?->diffForHumans();
                                    @endphp
                                    <article class="flex items-start gap-3.5 pt-4 first:pt-0 group">
                                        <a href="{{ route('external.show', $rel) }}" class="w-20 h-20 sm:w-24 sm:h-24 rounded-xl overflow-hidden bg-white shrink-0 block border border-gray-100">
                                            @if($rel->thumbnail_url)
                                                <img src="{{ $rel->thumbnail_url }}"
                                                     alt="{{ $rel->title }}"
                                                     loading="lazy"
                                                     referrerpolicy="no-referrer"
                                                     onerror="this.onerror=null; this.className='w-full h-full object-contain p-1.5 bg-white'; this.src='{{ asset('images/ujjain-wale.jpeg') }}';"
                                                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                                            @else
                                                <img src="{{ asset('images/ujjain-wale.jpeg') }}" alt="{{ $rel->title }}" class="w-full h-full object-contain p-1.5 bg-white">
                                            @endif
                                        </a>
                                        <div class="min-w-0 flex-grow">
                                            <span class="text-xs font-bold text-[#FE3813] uppercase tracking-wider block mb-1 truncate">
                                                {{ $relSource }}
                                            </span>
                                            <h4 class="font-display font-bold text-base sm:text-[17px] text-ink group-hover:text-[#FE3813] transition-colors line-clamp-2 leading-snug mb-1.5">
                                                <a href="{{ route('external.show', $rel) }}">{{ $rel->title }}</a>
                                            </h4>
                                            @if($relTime)
                                                <span class="text-xs text-gray-500">{{ $relTime }}</span>
                                            @endif
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- News Categories Widget -->
                    @if(isset($categories) && $categories->isNotEmpty())
                        <div class="bg-white rounded-3xl p-6 border border-gray-200/70 shadow-xs">
                            <h3 class="font-display font-bold text-lg text-ink pb-3 mb-4 border-b border-gray-100">
                                News Topics &middot; विषय
                            </h3>
                            <div class="flex flex-wrap gap-2">
                                @foreach($categories as $cat)
                                    <a href="{{ route('external.index', ['category' => $cat->slug]) }}" class="px-3.5 py-1.5 rounded-xl bg-gray-50 hover:bg-[#FE3813] hover:text-white text-gray-700 border border-gray-200/70 text-sm font-semibold transition-colors">
                                        {{ str_replace('उज्जैन>', '', $cat->name) }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Business Directory Mini CTA -->
                    <div class="bg-gradient-to-br from-slate-950 via-gray-900 to-[#1F3A4B] text-white rounded-3xl p-6 shadow-md relative overflow-hidden">
                        <div class="absolute -right-8 -top-8 w-32 h-32 rounded-full bg-[#FE3813]/20 blur-2xl pointer-events-none"></div>
                        <span class="text-[10px] font-bold uppercase tracking-widest text-white/75 block mb-2">Ujjain734 Directory</span>
                        <h4 class="font-display font-bold text-lg text-white leading-snug mb-2">
                            Discover Trusted Businesses in Ujjain
                        </h4>
                        <p class="text-xs text-gray-300 font-light leading-relaxed mb-4">
                            Find verified local shops, temples, hotels, clinics, and services near you.
                        </p>
                        <a href="{{ route('directory') }}" class="inline-flex items-center gap-1.5 bg-[#FE3813] hover:bg-[#E02E0D] text-white font-bold text-xs px-4 py-2.5 rounded-xl transition-all">
                            Browse Directory &rarr;
                        </a>
                    </div>

                </aside>

            </div>
        </article>
    </div>
</x-app-layout>
