<x-filament-panels::page>
    <div class="space-y-6">
        @if(count($connectedAccounts) > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($connectedAccounts as $account)
                    <x-filament::card>
                        <div class="flex items-center space-x-4">
                            @if(isset($account->meta['avatar']))
                                <img src="{{ $account->meta['avatar'] }}" alt="Avatar" style="width: 3rem; height: 3rem; object-fit: cover; border-radius: 9999px;" class="rounded-full">
                            @endif
                            <div>
                                <h3 class="text-lg font-medium">{{ ucfirst($account->provider) }}</h3>
                                <p class="text-sm text-gray-500 dark:text-gray-400">
                                    {{ $account->meta['name'] ?? 'Connected' }}
                                </p>
                            </div>
                        </div>
                    </x-filament::card>
                @endforeach
            </div>

            @if(count($managedPages) > 0)
                <x-filament::section>
                    <x-slot name="heading">
                        Your Facebook Pages (Auto-Fetch Feed)
                    </x-slot>
                    <x-slot name="description">
                        Click "Sync as News Source" to automatically pull posts from any of your Facebook Pages every 30 minutes into Live News.
                    </x-slot>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($managedPages as $page)
                            @php
                                $alreadySynced = \App\Models\NewsSource::where('facebook_page_id', $page['id'])->where('active', true)->exists();
                            @endphp
                            <div class="flex items-center justify-between gap-4 p-4 rounded-xl border border-gray-200 dark:border-gray-700">
                                <div class="flex items-center gap-3 min-w-0">
                                    @if($page['picture_url'])
                                        <img src="{{ $page['picture_url'] }}" alt="{{ $page['name'] }}" class="w-10 h-10 rounded-full object-cover shrink-0">
                                    @endif
                                    <div class="min-w-0">
                                        <div class="font-semibold text-sm truncate">{{ $page['name'] }}</div>
                                        <div class="text-xs text-gray-500">Page ID: {{ $page['id'] }}</div>
                                    </div>
                                </div>

                                <x-filament::button
                                    wire:click="syncFacebookPageAsNewsSource('{{ $page['id'] }}')"
                                    size="sm"
                                    :color="$alreadySynced ? 'success' : 'primary'"
                                >
                                    {{ $alreadySynced ? 'Re-Sync & Fetch' : 'Sync as News Source' }}
                                </x-filament::button>
                            </div>
                        @endforeach
                    </div>
                </x-filament::section>
            @endif
        @else
            <x-filament::card>
                <div class="text-center py-6">
                    <p class="text-gray-500 dark:text-gray-400">No social accounts connected yet.</p>
                    <p class="text-sm mt-2">Click "Connect Facebook" in the top right to connect your Facebook Page and auto-fetch posts.</p>
                </div>
            </x-filament::card>
        @endif

        <x-filament::card>
            <h3 class="text-base font-semibold mb-2">Want to pull posts from a Public Facebook Group?</h3>
            <p class="text-sm text-gray-600 dark:text-gray-400 leading-relaxed">
                Meta permanently retired the Facebook Groups API in 2024, so direct Group API connections aren't permitted by Facebook.
                For any <strong>public</strong> Facebook Group, you can generate an RSS URL using a bridge service (such as <em>RSS.app</em> or <em>FetchRSS</em>) and add it under <strong>News Sources &rarr; Create</strong> as an RSS Feed — our scheduler will fetch and categorize it automatically alongside your Facebook Pages.
            </p>
        </x-filament::card>
    </div>
</x-filament-panels::page>
