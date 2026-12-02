<?php

namespace App\Filament\Pages;

use App\Models\Category;
use App\Models\NewsSource;
use App\Models\SocialAccount;
use App\Services\FacebookService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;

class SocialAccounts extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-share';

    protected static string $view = 'filament.pages.social-accounts';

    protected static ?string $navigationGroup = 'Settings';

    public $connectedAccounts = [];

    /**
     * @var array<int, array{id: string, name: string, access_token: ?string, link: ?string, picture_url: ?string}>
     */
    public array $managedPages = [];

    public function mount(FacebookService $facebookService): void
    {
        $this->connectedAccounts = SocialAccount::where('user_id', Auth::id())->get();

        $fbAccount = $this->connectedAccounts->firstWhere('provider', 'facebook')
            ?? SocialAccount::where('provider', 'facebook')->first();

        if ($fbAccount) {
            $this->managedPages = $facebookService->getManagedPages($fbAccount);
        }
    }

    public function syncFacebookPageAsNewsSource(string $pageId): void
    {
        $page = collect($this->managedPages)->firstWhere('id', $pageId);

        if (! $page) {
            Notification::make()
                ->title('Facebook Page not found')
                ->danger()
                ->send();

            return;
        }

        $ujjainCategory = Category::where('slug', 'ujjain-news')->first();

        NewsSource::updateOrCreate(
            ['facebook_page_id' => $page['id']],
            [
                'name' => $page['name'].' (Facebook)',
                'source_type' => NewsSource::TYPE_FACEBOOK_PAGE,
                'website_url' => $page['link'],
                'facebook_page_token' => $page['access_token'],
                'default_category_id' => $ujjainCategory?->id,
                'active' => true,
            ]
        );

        Artisan::call('app:fetch-headlines');

        Notification::make()
            ->title('Facebook Page Connected & Synced')
            ->body("{$page['name']} is now an active auto-fetching News Source.")
            ->success()
            ->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('connectFacebook')
                ->label('Connect Facebook')
                ->icon('heroicon-o-link')
                ->color('primary')
                ->url(route('socialite.redirect', ['provider' => 'facebook']))
                ->openUrlInNewTab(false),
        ];
    }
}
