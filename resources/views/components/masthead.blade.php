<div x-data="{ mobileMenuOpen: false }">
    <header class="py-2 md:py-2.5 px-6 md:px-10 sticky top-0 bg-white/95 backdrop-blur-md border-b border-gray-200 z-50 transition-all duration-300 shadow-sm">
        <div class="max-w-7xl mx-auto flex items-center justify-between gap-4">
            <!-- Left Side: Logo & Weather -->
            <div class="flex items-center gap-3 sm:gap-4 shrink-0">
                <!-- Logo & Brand Name -->
                <a href="/" class="flex items-center relative z-50 group" aria-label="Ujjain Wale Home">
                    <img src="{{ asset('images/ujjain-wale.jpeg') }}" 
                         alt="Ujjain 734" 
                         onerror="if(!this.src.includes('/public/')){ this.src = this.src.replace('/images/', '/public/images/'); }"
                         class="h-14 sm:h-16 md:h-20 w-auto object-contain transition-transform duration-300 group-hover:scale-105 drop-shadow-xs">
                </a>
                
                <!-- Weather / Date (Real Indore Temperature) -->
                <div class="hidden sm:flex flex-col border-l border-gray-200 pl-3.5 sm:pl-4 py-0.5 relative z-50">
                    <span class="text-[10px] font-sans font-bold text-gray-400 uppercase tracking-widest">{{ now()->format('l, M j') }}</span>
                    <span class="text-xs font-sans font-bold text-ink flex items-center gap-1.5 mt-0.5">
                        <svg class="w-3.5 h-3.5 text-amber-500 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z" clip-rule="evenodd"></path></svg>
                        <span>{{ $weather['temp'] ?? 26 }}°C {{ $weather['city'] ?? 'Indore' }}</span>
                    </span>
                </div>
            </div>

            <!-- Right Side: Desktop Nav (Right Aligned) + Actions -->
            <div class="flex items-center justify-end gap-5 lg:gap-7 relative z-50">
                <!-- Desktop Nav -->
                <nav class="hidden md:flex items-center space-x-4 lg:space-x-6 font-sans font-bold text-xs uppercase tracking-widest">
                    <a href="{{ route('home') }}" class="py-2 transition-all relative {{ request()->routeIs('home') ? 'text-ink font-black after:content-[\'\'] after:absolute after:bottom-0 after:left-0 after:w-full after:h-[3px] after:bg-[#FE3813] after:rounded-full' : 'text-gray-700 hover:text-ink' }}">Home</a>

                    <!-- Categories Dropdown (News) -->
                    <div x-data="{ open: false }" @mouseleave="open = false" class="relative">
                        <button @mouseenter="open = true" @click="open = !open" class="text-gray-700 hover:text-ink transition-colors flex items-center gap-1 focus:outline-none py-2 font-bold text-xs uppercase tracking-widest">
                            News
                            <svg :class="{'rotate-180': open}" class="w-3 h-3 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                        <!-- Dropdown Panel -->
                        <div x-show="open" style="display: none;" 
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 translate-y-2 scale-98"
                             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                             x-transition:leave-end="opacity-0 translate-y-2 scale-98"
                             class="absolute top-full left-0 w-72 pt-2 normal-case tracking-normal">
                            <div class="bg-white/95 backdrop-blur-md rounded-2xl shadow-[0_15px_40px_rgba(0,0,0,0.12)] border border-gray-100 p-2 flex flex-col gap-0.5 relative z-50">
                                @foreach($newsCategories as $category)
                                    <a href="{{ route('categories.show', $category) }}" 
                                       class="px-3.5 py-2.5 hover:bg-red-50 hover:text-red-950 text-gray-800 text-[15px] font-sans font-semibold tracking-normal rounded-xl transition-all flex items-center justify-between group/cat">
                                        <span class="leading-snug">{{ $category->name }}</span>
                                        @if($category->slug === 'ujjain-news')
                                            <span class="inline-flex items-center gap-1 bg-red-50 text-red-600 border border-red-200/80 text-[10px] font-bold px-2 py-0.5 rounded-full uppercase tracking-wider shadow-2xs shrink-0">
                                                <span class="w-1.5 h-1.5 rounded-full bg-red-500 animate-pulse"></span>
                                                Live
                                            </span>
                                        @else
                                            <svg class="w-3.5 h-3.5 text-gray-300 group-hover/cat:text-[#FE3813] group-hover/cat:translate-x-0.5 transition-all shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path></svg>
                                        @endif
                                    </a>
                                @endforeach

                                <div class="pt-1.5 mt-1 border-t border-gray-100">
                                    <a href="{{ route('external.index') }}" class="px-3.5 py-2.5 rounded-xl text-[13.5px] font-bold tracking-normal text-[#FE3813] hover:text-red-950 hover:bg-red-50/70 transition-colors flex items-center justify-between">
                                        <span>सभी समाचार (All News)</span>
                                        <span>&rarr;</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <a href="{{ route('blog') }}" class="py-2 transition-all relative {{ request()->routeIs('blog') ? 'text-ink font-black after:content-[\'\'] after:absolute after:bottom-0 after:left-0 after:w-full after:h-[3px] after:bg-[#FE3813] after:rounded-full' : 'text-gray-700 hover:text-ink' }}">Stories</a>

                    <a href="{{ route('directory') }}" class="py-2 transition-all relative {{ request()->routeIs('directory*') ? 'text-ink font-black after:content-[\'\'] after:absolute after:bottom-0 after:left-0 after:w-full after:h-[3px] after:bg-[#FE3813] after:rounded-full' : 'text-gray-700 hover:text-ink' }}">Businesses</a>

                    <a href="{{ route('external.index') }}" class="py-2 transition-all relative {{ request()->routeIs('external.*') ? 'text-ink font-black after:content-[\'\'] after:absolute after:bottom-0 after:left-0 after:w-full after:h-[3px] after:bg-[#FE3813] after:rounded-full' : 'text-gray-700 hover:text-ink' }}">Trending</a>
                    
                    @auth
                        <a href="{{ route('dashboard') }}" class="py-2 transition-all relative {{ request()->routeIs('dashboard*') ? 'text-ink font-black after:content-[\'\'] after:absolute after:bottom-0 after:left-0 after:w-full after:h-[3px] after:bg-[#FE3813] after:rounded-full' : 'text-gray-700 hover:text-ink' }}">Dashboard</a>

                        @if(auth()->user()->hasRole(['Admin', 'Editor', 'Author']))
                            <a href="{{ url('/portal') }}" class="py-2 text-purple-700 hover:text-purple-900 font-bold transition-colors">Staff Panel</a>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="py-2 text-gray-700 hover:text-ink transition-colors">Log In</a>
                    @endauth
                </nav>

                <!-- Action buttons -->
                <div class="flex items-center space-x-3.5">
                    <!-- CTA Button -->
                    <a href="{{ route('directory.register') }}" class="hidden md:inline-flex items-center gap-1.5 bg-[#FE3813] hover:bg-[#E02E0D] text-white font-black px-4 py-2 rounded-full shadow-sm shadow-red-500/25 transition-all text-xs tracking-wider uppercase font-sans hover:shadow-md hover:shadow-red-500/35 hover:-translate-y-0.5">
                        + List Business
                    </a>

                    @auth
                        <!-- User Account Dropdown -->
                        <div x-data="{ userOpen: false }" @mouseleave="userOpen = false" class="relative hidden md:block">
                            <button @mouseenter="userOpen = true" @click="userOpen = !userOpen" 
                                    class="flex items-center gap-2 py-1 px-2.5 rounded-full bg-slate-100 hover:bg-slate-200 border border-slate-200 text-ink font-sans font-bold text-xs transition-all focus:outline-none">
                                <span class="w-6 h-6 rounded-full bg-[#FE3813] text-white flex items-center justify-center text-[11px] font-black uppercase">
                                    {{ substr(auth()->user()->name, 0, 1) }}
                                </span>
                                <span class="max-w-[85px] truncate">{{ auth()->user()->name }}</span>
                                <svg :class="{'rotate-180': userOpen}" class="w-3.5 h-3.5 transition-transform duration-200 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                            </button>

                            <!-- Dropdown panel -->
                            <div x-show="userOpen" style="display: none;"
                                 x-transition:enter="transition ease-out duration-150"
                                 x-transition:enter-start="opacity-0 translate-y-2 scale-98"
                                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                 x-transition:leave="transition ease-in duration-100"
                                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                 x-transition:leave-end="opacity-0 translate-y-2 scale-98"
                                 class="absolute top-full right-0 w-64 pt-2 z-50">
                                <div class="bg-white rounded-2xl shadow-xl border border-gray-100 p-2 flex flex-col gap-0.5">
                                    <div class="px-3 py-2 border-b border-gray-100 mb-1">
                                        <p class="text-[10px] font-sans text-gray-400 uppercase tracking-widest font-bold">Business Account</p>
                                        <p class="text-xs font-sans font-bold text-ink truncate">{{ auth()->user()->name }}</p>
                                        <p class="text-[10px] font-sans text-gray-400 truncate">{{ auth()->user()->email }}</p>
                                    </div>

                                    <!-- Dashboard Overview -->
                                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-sans font-bold text-gray-700 hover:text-ink hover:bg-red-50/60 transition-colors">
                                        <svg class="w-4 h-4 text-[#FE3813]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                                        <span>Dashboard Overview</span>
                                    </a>

                                    <!-- My Businesses -->
                                    <a href="{{ route('dashboard.businesses') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-sans font-bold text-gray-700 hover:text-ink hover:bg-slate-50 transition-colors">
                                        <svg class="w-4 h-4 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                                        <span>My Businesses</span>
                                        <span class="ml-auto bg-slate-100 text-[10px] px-1.5 py-0.5 rounded-full font-bold text-gray-600">{{ auth()->user()->businesses()->count() }}</span>
                                    </a>

                                    <!-- My Reviews -->
                                    <a href="{{ route('dashboard.reviews') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-sans font-bold text-gray-700 hover:text-ink hover:bg-slate-50 transition-colors">
                                        <svg class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path></svg>
                                        <span>My Reviews</span>
                                    </a>

                                    <!-- Profile -->
                                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-sans font-bold text-gray-700 hover:text-ink hover:bg-slate-50 transition-colors">
                                        <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                                        <span>Edit Profile</span>
                                    </a>

                                    @if(auth()->user()->hasRole(['Admin', 'Editor', 'Author']))
                                        <a href="{{ url('/portal') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-sans font-bold text-purple-700 hover:bg-purple-50 transition-colors">
                                            <svg class="w-4 h-4 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                                            <span>Staff Panel</span>
                                        </a>
                                    @endif

                                    <div class="border-t border-gray-100 mt-1 pt-1">
                                        <form method="POST" action="{{ route('logout') }}">
                                            @csrf
                                            <button type="submit" class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-sans font-bold text-red-600 hover:bg-red-50 transition-colors">
                                                <svg class="w-4 h-4 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                                                <span>Log Out</span>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endauth
                    
                    <button type="button" @click="$dispatch('open-search')" aria-label="Search" class="p-2 rounded-full text-gray-600 hover:text-ink hover:bg-gray-100 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </button>
                    <button @click="mobileMenuOpen = !mobileMenuOpen" class="md:hidden p-2 rounded-full text-gray-700 hover:text-ink hover:bg-gray-100 transition-colors">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path x-show="!mobileMenuOpen" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                            <path x-show="mobileMenuOpen" style="display:none;" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile Menu Overlay -->
        <div x-show="mobileMenuOpen" style="display:none;"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-4"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 -translate-y-4"
             class="absolute top-full left-0 w-full bg-paper border-b border-newsprint shadow-xl z-40 md:hidden">
            <nav class="flex flex-col font-sans font-medium p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-gray-200/80 pb-3 text-xs font-sans font-bold text-gray-500">
                    <span>{{ now()->format('l, M j') }}</span>
                    <span class="flex items-center gap-1.5 text-ink">
                        <svg class="w-3.5 h-3.5 text-amber-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z" clip-rule="evenodd"></path></svg>
                        {{ $weather['temp'] ?? 26 }}°C {{ $weather['city'] ?? 'Indore' }}
                    </span>
                </div>
                <a href="{{ route('home') }}" class="text-ink hover:text-[#FE3813] transition-colors text-lg border-b border-newsprint pb-2 {{ request()->routeIs('home') ? 'font-bold text-[#FE3813]' : '' }}">Home</a>
                <a href="{{ route('blog') }}" class="text-ink hover:text-[#FE3813] transition-colors text-lg border-b border-newsprint pb-2 {{ request()->routeIs('blog') ? 'font-bold text-[#FE3813]' : '' }}">Stories</a>
                <button type="button" @click="mobileMenuOpen = false; $dispatch('open-search')" class="text-left text-ink hover:text-[#FE3813] transition-colors text-lg border-b border-newsprint pb-2 flex items-center justify-between">
                    <span>Search</span>
                    <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </button>
                <a href="{{ route('external.index') }}" class="text-ink hover:text-[#FE3813] transition-colors text-lg border-b border-newsprint pb-2 {{ request()->routeIs('external.*') ? 'font-bold text-[#FE3813]' : '' }}">Trending</a>
                <a href="{{ route('directory') }}" class="text-directory-blue hover:text-[#FE3813] transition-colors text-lg border-b border-newsprint pb-2 {{ request()->routeIs('directory*') ? 'font-bold' : '' }}">Businesses</a>
                
                @auth
                    <div class="pt-3 border-t border-gray-200/80 space-y-2">
                        <div class="flex items-center gap-2 mb-2">
                            <span class="w-7 h-7 rounded-full bg-[#FE3813] text-white flex items-center justify-center text-xs font-black uppercase">
                                {{ substr(auth()->user()->name, 0, 1) }}
                            </span>
                            <div>
                                <p class="text-xs font-bold text-ink">{{ auth()->user()->name }}</p>
                                <p class="text-[10px] text-gray-500">Business Control Center</p>
                            </div>
                        </div>
                        <a href="{{ route('dashboard') }}" class="text-ink hover:text-[#FE3813] font-bold transition-colors text-base flex items-center justify-between py-1.5 {{ request()->routeIs('dashboard') ? 'text-[#FE3813]' : '' }}">
                            <span>Dashboard Overview</span>
                            <span class="text-xs">&rarr;</span>
                        </a>
                        <a href="{{ route('dashboard.businesses') }}" class="text-ink hover:text-[#FE3813] font-medium transition-colors text-base flex items-center justify-between py-1.5 {{ request()->routeIs('dashboard.businesses*') ? 'text-[#FE3813] font-bold' : '' }}">
                            <span>My Businesses</span>
                            <span class="text-xs bg-slate-200 px-2 py-0.5 rounded-full font-bold">{{ auth()->user()->businesses()->count() }}</span>
                        </a>
                        <a href="{{ route('dashboard.reviews') }}" class="text-ink hover:text-[#FE3813] font-medium transition-colors text-base flex items-center justify-between py-1.5">
                            <span>My Reviews</span>
                        </a>
                        <a href="{{ route('profile.edit') }}" class="text-ink hover:text-[#FE3813] font-medium transition-colors text-base flex items-center justify-between py-1.5">
                            <span>Edit Profile</span>
                        </a>
                        @if(auth()->user()->hasRole(['Admin', 'Editor', 'Author']))
                            <a href="{{ url('/portal') }}" class="text-purple-700 font-bold transition-colors text-base flex items-center justify-between py-1.5">
                                <span>Staff Panel</span>
                            </a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}" class="mt-2 pt-2 border-t border-gray-200">
                            @csrf
                            <button type="submit" class="text-red-600 font-bold text-base hover:text-red-700 w-full text-left">Log Out</button>
                        </form>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="text-ink hover:text-[#FE3813] transition-colors text-lg border-b border-newsprint pb-2">Log In</a>
                @endauth
                
                <a href="{{ route('directory.register') }}" class="bg-[#FE3813] text-white text-center px-4 py-3 rounded-xl hover:bg-[#E02E0D] transition-colors shadow-md shadow-red-500/25 font-black tracking-widest uppercase text-sm mt-4">
                    + List Your Business
                </a>
            </nav>
        </div>
    </header>

    @livewire('global-search')
</div>
