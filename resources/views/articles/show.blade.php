@php
    $articleFeaturedImage = $article->getFirstMediaUrl('featured_image') ?: ($article->getFirstMediaUrl('cover') ?: $article->getFirstMediaUrl('media'));
    $firstCategory = $article->categories->first();
    $authorName = $article->author?->name ?? 'Ujjain734 Editorial';
    $publishedDate = $article->published_at?->format('M j, Y') ?? 'Draft';
    $shareUrl = urlencode(url()->current());
    $shareText = urlencode($article->title . ' - Read on Ujjain734: ');
@endphp

<x-app-layout :title="$article->title" :description="$article->dek ?: Str::limit(strip_tags($article->body), 160)" :image="$articleFeaturedImage">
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
                        <a href="{{ route('blog') }}" class="hover:text-[#FE3813] transition-colors font-medium">
                            Stories
                        </a>
                    </li>
                    @if($firstCategory)
                        <li class="text-gray-300">/</li>
                        <li>
                            <a href="{{ route('blog', ['category' => $firstCategory->slug]) }}" class="hover:text-[#FE3813] transition-colors font-medium text-gray-600">
                                {{ str_replace('उज्जैन>', '', $firstCategory->name) }}
                            </a>
                        </li>
                    @endif
                    <li class="text-gray-300">/</li>
                    <li class="font-semibold text-ink truncate max-w-[200px] sm:max-w-md">
                        {{ $article->title }}
                    </li>
                </ol>
            </div>
        </nav>

        <!-- Main Article Container -->
        <article class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 md:pt-10">

            <!-- 2-Column Editorial Layout -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-start">

                <!-- Left / Main Story Column (8 Cols) -->
                <div class="lg:col-span-8 space-y-8">

                    <!-- Editorial Header (Flush Left with Article Column) -->
                    <header class="text-left">
                        <div class="flex flex-wrap items-center gap-2 mb-4">
                            <span class="inline-flex items-center gap-1.5 bg-red-50 text-[#FE3813] border border-red-200/80 px-3 py-1 rounded-full text-[11px] font-bold tracking-widest uppercase">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#FE3813]"></span>
                                Ujjain Story &middot; आलेख
                            </span>

                            @foreach($article->categories->take(3) as $cat)
                                <a href="{{ route('blog', ['category' => $cat->slug]) }}" class="bg-white hover:bg-gray-100 text-gray-700 border border-gray-200 px-3 py-1 rounded-full text-xs font-semibold transition-colors">
                                    {{ str_replace('उज्जैन>', '', $cat->name) }}
                                </a>
                            @endforeach
                        </div>

                        <h1 class="font-display font-black text-3xl sm:text-4xl md:text-5xl text-ink leading-snug sm:leading-[1.32] tracking-tight mb-5">
                            {{ $article->title }}
                        </h1>

                        @if($article->dek)
                            <p class="font-sans text-lg sm:text-xl text-gray-600 font-normal leading-relaxed border-l-4 border-[#FE3813] pl-4 mb-6">
                                {{ $article->dek }}
                            </p>
                        @endif

                        <!-- Meta & Share Strip -->
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 py-4 border-y border-gray-200/80">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-full bg-gradient-to-br from-[#FE3813] to-[#C42B0D] text-white font-bold text-sm flex items-center justify-center shadow-2xs shrink-0">
                                    {{ strtoupper(substr($authorName, 0, 1)) }}
                                </div>
                                <div>
                                    <div class="font-bold text-sm text-ink">{{ $authorName }}</div>
                                    <div class="flex items-center gap-2 text-xs text-gray-500 font-medium">
                                        <span>{{ $publishedDate }}</span>
                                        <span>&middot;</span>
                                        <span>{{ $article->reading_time }} min read</span>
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

                    @if($articleFeaturedImage)
                        <figure class="rounded-3xl overflow-hidden bg-gray-100 border border-gray-200/80 shadow-md">
                            <img src="{{ $articleFeaturedImage }}"
                                 alt="{{ $article->title }}"
                                 referrerpolicy="no-referrer"
                                 onerror="if(this.src.includes('/storage/') && !this.src.includes('/storage/app/public/')){ this.src = this.src.replace('/storage/', '/storage/app/public/'); } else { this.onerror=null; this.closest('figure').style.display='none'; }"
                                 class="w-full max-h-[520px] object-cover">
                        </figure>
                    @endif

                    <!-- Story Body Surface -->
                    <div class="bg-white rounded-3xl p-6 sm:p-10 md:p-12 border border-gray-200/70 shadow-xs">
                        <div class="article-prose max-w-none">
                            {!! $article->formatted_body !!}
                        </div>

                        <!-- Bottom Story Footer -->
                        <div class="mt-12 pt-8 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-bold text-gray-400 uppercase tracking-wider mr-1">Filed under:</span>
                                @forelse($article->categories as $cat)
                                    <a href="{{ route('blog', ['category' => $cat->slug]) }}" class="text-xs font-semibold text-gray-700 bg-gray-100 hover:bg-[#FE3813] hover:text-white px-3 py-1 rounded-full transition-colors">
                                        {{ str_replace('उज्जैन>', '', $cat->name) }}
                                    </a>
                                @empty
                                    <a href="{{ route('blog') }}" class="text-xs font-semibold text-gray-700 bg-gray-100 hover:bg-[#FE3813] hover:text-white px-3 py-1 rounded-full transition-colors">
                                        Stories
                                    </a>
                                @endforelse
                            </div>

                            <div class="flex items-center gap-4 shrink-0">
                                <a href="https://wa.me/?text={{ $shareText }}{{ $shareUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#25D366] hover:underline">
                                    <span>Share on WhatsApp &rarr;</span>
                                </a>
                                <a href="https://www.facebook.com/sharer/sharer.php?u={{ $shareUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#1877F2] hover:underline">
                                    <span>Share on Facebook &rarr;</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Rectangle Ad Slot -->
                    <x-ad-space size="large-rectangle" class="my-4" />

                    <!-- Mentioned Businesses -->
                    @if($article->mentionedBusinesses->count())
                        <section class="bg-white rounded-3xl p-6 sm:p-8 border border-gray-200/70 shadow-xs">
                            <h3 class="font-display font-bold text-xl sm:text-2xl text-ink mb-6 flex items-center gap-2.5">
                                <span class="w-1.5 h-6 bg-[#FE3813] rounded-full inline-block"></span>
                                Mentioned in This Story
                            </h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                @foreach($article->mentionedBusinesses as $business)
                                    <div class="p-5 border border-gray-100 rounded-2xl bg-gray-50/70 hover:bg-white hover:shadow-sm transition-all flex flex-col justify-between">
                                        <div>
                                            <h4 class="font-display font-bold text-lg text-ink mb-1">
                                                <a href="{{ route('directory.show', $business) }}" class="hover:text-[#FE3813] transition-colors">
                                                    {{ $business->name }}
                                                </a>
                                            </h4>
                                            @if($business->address)
                                                <p class="font-sans text-xs text-gray-600 mb-3 leading-relaxed">{{ $business->address }}</p>
                                            @endif
                                        </div>

                                        <div class="flex items-center justify-between pt-3 border-t border-gray-200/60 text-xs font-sans">
                                            @if($business->phone)
                                                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $business->phone) }}" class="font-semibold text-gray-700 hover:text-ink">{{ $business->phone }}</a>
                                            @else
                                                <span class="text-gray-400">Ujjain Directory</span>
                                            @endif
                                            <a href="{{ route('directory.show', $business) }}" class="font-bold text-[#FE3813] hover:underline">View Profile &rarr;</a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </section>
                    @endif
                </div>

                <!-- Right Sidebar (4 Cols) -->
                <aside class="lg:col-span-4 space-y-6">

                    <!-- Related / More Stories -->
                    @if(isset($relatedArticles) && $relatedArticles->isNotEmpty())
                        <div class="bg-white rounded-3xl p-6 border border-gray-200/70 shadow-xs">
                            <div class="flex items-center justify-between pb-3 mb-5 border-b border-gray-100">
                                <h3 class="font-display font-bold text-xl text-ink flex items-center gap-2">
                                    <span class="w-1.5 h-5 bg-[#FE3813] rounded-full inline-block"></span>
                                    More Stories
                                </h3>
                                <a href="{{ route('blog') }}" class="text-sm font-bold text-[#FE3813] hover:underline">All &rarr;</a>
                            </div>

                            <div class="space-y-4 divide-y divide-gray-100">
                                @foreach($relatedArticles as $related)
                                    @php
                                        $relImg = $related->getFirstMediaUrl('featured_image') ?: ($related->getFirstMediaUrl('cover') ?: $related->getFirstMediaUrl('media'));
                                        $relCat = $related->categories->first()?->name;
                                    @endphp
                                    <article class="flex items-start gap-3.5 pt-4 first:pt-0 group">
                                        <a href="{{ route('articles.show', $related) }}" class="w-20 h-20 sm:w-24 sm:h-24 rounded-xl overflow-hidden bg-white shrink-0 block border border-gray-100">
                                            @if($relImg)
                                                <img src="{{ $relImg }}"
                                                     alt="{{ $related->title }}"
                                                     loading="lazy"
                                                     onerror="if(this.src.includes('/storage/') && !this.src.includes('/storage/app/public/')){ this.src = this.src.replace('/storage/', '/storage/app/public/'); } else { this.onerror=null; this.className='w-full h-full object-contain p-1.5 bg-white'; this.src='{{ asset('images/ujjain-wale.jpeg') }}'; }"
                                                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                                            @else
                                                <img src="{{ asset('images/ujjain-wale.jpeg') }}" alt="{{ $related->title }}" class="w-full h-full object-contain p-1.5 bg-white">
                                            @endif
                                        </a>
                                        <div class="min-w-0 flex-grow">
                                            @if($relCat)
                                                <span class="text-xs font-bold text-[#FE3813] block mb-1 truncate">
                                                    {{ str_replace('उज्जैन>', '', $relCat) }}
                                                </span>
                                            @endif
                                            <h4 class="font-display font-bold text-base sm:text-[17px] text-ink group-hover:text-[#FE3813] transition-colors line-clamp-2 leading-snug mb-1.5">
                                                <a href="{{ route('articles.show', $related) }}">{{ $related->title }}</a>
                                            </h4>
                                            <span class="text-xs text-gray-500">
                                                {{ $related->published_at?->format('M j, Y') }}
                                            </span>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Story Categories Widget -->
                    @if(isset($categories) && $categories->isNotEmpty())
                        <div class="bg-white rounded-3xl p-6 border border-gray-200/70 shadow-xs">
                            <h3 class="font-display font-bold text-lg text-ink pb-3 mb-4 border-b border-gray-100">
                                Explore Topics &middot; विषय
                            </h3>
                            <div class="flex flex-wrap gap-2">
                                @foreach($categories as $cat)
                                    <a href="{{ route('blog', ['category' => $cat->slug]) }}" class="px-3.5 py-1.5 rounded-xl bg-gray-50 hover:bg-[#FE3813] hover:text-white text-gray-700 border border-gray-200/70 text-sm font-semibold transition-colors">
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
