<x-app-layout title="Stories">
    <!-- Header -->
    <div class="bg-paper border-b border-newsprint py-12 md:py-16 px-6 md:px-10">
        <div class="max-w-7xl mx-auto text-center">
            <span class="text-[#FE3813] font-sans font-bold text-xs tracking-widest uppercase mb-3 inline-flex items-center gap-1.5 bg-red-50 px-3.5 py-1 rounded-full border border-red-200/80">
                <span class="w-1.5 h-1.5 rounded-full bg-[#FE3813]"></span>
                Ujjain Journal &amp; Stories
            </span>
            <h1 class="font-display font-black text-4xl md:text-6xl text-ink tracking-tight mb-4">Stories</h1>
            <p class="font-sans text-gray-500 max-w-2xl mx-auto text-base md:text-lg">
                Explore local stories, cultural reflections, in-depth reports, and the pulse of Ujjain.
            </p>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-6 md:px-10 py-10 md:py-14">
        <div class="flex flex-col lg:flex-row gap-10 lg:gap-12 items-start">
            
            <!-- Left Side: Search & Filter Sidebar -->
            <aside class="w-full lg:w-72 xl:w-80 flex-shrink-0 lg:sticky lg:top-24 space-y-6">
                <!-- Search Form -->
                <div class="bg-white p-5 rounded-2xl border border-gray-200/90 shadow-sm">
                    <h3 class="text-xs font-sans font-bold text-gray-400 uppercase tracking-widest mb-3">Search Stories</h3>
                    <form method="GET" action="{{ route('blog') }}" class="relative">
                        @if(request('category'))
                            <input type="hidden" name="category" value="{{ request('category') }}">
                        @endif
                        <input type="text" 
                               name="search" 
                               value="{{ request('search') }}" 
                               placeholder="Search stories..." 
                               class="w-full pl-10 pr-8 py-2.5 rounded-xl border border-gray-200 bg-gray-50/60 text-sm font-sans focus:outline-none focus:bg-white focus:border-[#FE3813] focus:ring-1 focus:ring-[#FE3813] text-ink placeholder-gray-400 transition-all">
                        <svg class="w-4 h-4 text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                        @if(request('search'))
                            <a href="{{ route('blog', request()->except('search', 'page')) }}" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-ink text-sm font-bold">
                                &times;
                            </a>
                        @endif
                    </form>
                </div>

                <!-- Categories Filter -->
                <div class="bg-white p-5 rounded-2xl border border-gray-200/90 shadow-sm">
                    <div class="flex items-center justify-between mb-3 pb-2 border-b border-gray-100">
                        <h3 class="text-xs font-sans font-bold text-gray-400 uppercase tracking-widest">Categories &middot; श्रेणियाँ</h3>
                        @if(request('category') || request('search'))
                            <a href="{{ route('blog') }}" class="text-[11px] font-sans font-bold text-[#FE3813] hover:underline">
                                Reset
                            </a>
                        @endif
                    </div>

                    <!-- Category List -->
                    <div class="flex flex-row lg:flex-col gap-1.5 overflow-x-auto lg:overflow-visible pb-2 lg:pb-0 scrollbar-none">
                        <a href="{{ route('blog', request()->only('search')) }}" 
                           class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-sans font-bold transition-all whitespace-nowrap lg:whitespace-normal {{ !request('category') ? 'bg-[#FE3813] text-white shadow-sm shadow-red-500/25' : 'text-gray-700 hover:bg-gray-100 hover:text-ink' }}">
                            <span>All Stories</span>
                            <span class="hidden lg:inline-block text-[11px] opacity-80">&rarr;</span>
                        </a>

                        @foreach($categories as $category)
                            @php
                                $isActive = request('category') === $category->slug;
                            @endphp
                            <a href="{{ route('blog', array_merge(request()->only('search'), ['category' => $category->slug])) }}" 
                               class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-sans font-bold transition-all whitespace-nowrap lg:whitespace-normal {{ $isActive ? 'bg-[#FE3813] text-white shadow-sm shadow-red-500/25' : 'text-gray-700 hover:bg-gray-100 hover:text-ink' }}">
                                <span>{{ $category->name }}</span>
                                <span class="hidden lg:inline-block text-[11px] opacity-80 {{ $isActive ? 'text-white' : 'text-gray-400' }}">&rarr;</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </aside>

            <!-- Right Side: Stories Grid -->
            <main class="flex-1 min-w-0 w-full">
                <!-- Active Filter Banner (if filtering or searching) -->
                @if(request('category') || request('search'))
                    <div class="mb-6 p-4 bg-slate-50 border border-slate-200 rounded-2xl flex items-center justify-between gap-4">
                        <div class="flex items-center gap-2 flex-wrap text-xs font-sans">
                            <span class="text-gray-500">Filtered by:</span>
                            @if(request('category'))
                                <span class="bg-[#FE3813] text-white px-2.5 py-0.5 rounded-full font-bold">
                                    {{ $categories->firstWhere('slug', request('category'))?->name ?? request('category') }}
                                </span>
                            @endif
                            @if(request('search'))
                                <span class="bg-gray-200 text-ink px-2.5 py-0.5 rounded-full font-medium">
                                    "{{ request('search') }}"
                                </span>
                            @endif
                        </div>
                        <a href="{{ route('blog') }}" class="text-xs font-sans font-bold text-[#FE3813] hover:underline shrink-0">
                            Clear filters &times;
                        </a>
                    </div>
                @endif

                <!-- Articles Grid -->
                @if($articles->count() > 0)
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6 lg:gap-8">
                        @foreach($articles as $article)
                            <x-article-card :article="$article" variant="standard" />
                        @endforeach
                    </div>

                    <!-- Pagination -->
                    <div class="mt-14 pt-8 border-t border-gray-100">
                        {{ $articles->links() }}
                    </div>
                @else
                    <div class="text-center py-20 bg-white rounded-2xl border border-gray-100 shadow-sm max-w-lg mx-auto px-6">
                        <div class="w-16 h-16 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-4 text-gray-400">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"></path></svg>
                        </div>
                        <h3 class="font-display font-bold text-xl text-ink mb-2">No stories found</h3>
                        <p class="font-sans text-gray-500 text-sm mb-6">
                            @if(request('search') || request('category'))
                                We couldn't find any stories matching your current search or category filter.
                            @else
                                No published stories are available yet.
                            @endif
                        </p>
                        @if(request('search') || request('category'))
                            <a href="{{ route('blog') }}" class="inline-flex items-center px-5 py-2.5 bg-[#FE3813] hover:bg-[#E02E0D] text-white rounded-xl text-xs font-sans font-bold uppercase tracking-wider transition-all shadow-sm shadow-red-500/25">
                                Clear all filters
                            </a>
                        @endif
                    </div>
                @endif
            </main>
        </div>
    </div>
</x-app-layout>
