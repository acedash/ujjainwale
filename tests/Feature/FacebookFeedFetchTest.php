<?php

namespace Tests\Feature;

use App\Filament\Pages\SocialAccounts;
use App\Models\Category;
use App\Models\ExternalHeadline;
use App\Models\NewsSource;
use App\Models\SocialAccount;
use App\Models\User;
use App\Services\FacebookService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FacebookFeedFetchTest extends TestCase
{
    use RefreshDatabase;

    public function test_facebook_service_resolves_page_token_from_social_account_and_parses_posts(): void
    {
        $user = User::factory()->create();
        SocialAccount::create([
            'user_id' => $user->id,
            'provider' => 'facebook',
            'provider_user_id' => 'fb_user_123',
            'access_token' => 'user_access_token_xyz',
        ]);

        Http::fake([
            'https://graph.facebook.com/v19.0/me/accounts*' => Http::response([
                'data' => [
                    [
                        'id' => 'page_ujjain_734',
                        'name' => 'Ujjain734 News Page',
                        'access_token' => 'resolved_page_token_abc',
                    ],
                ],
            ], 200),
            'https://graph.facebook.com/v19.0/page_ujjain_734/posts*' => Http::response([
                'data' => [
                    [
                        'id' => 'page_ujjain_734_999111',
                        'message' => "उज्जैन महाकालेश्वर मंदिर में सावन सोमवार पर विशेष भस्म आरती का आयोजन\nसुबह से ही भक्तों की लंबी कतारें लगी रहीं।",
                        'full_picture' => 'https://example.com/mahakal-fb.jpg',
                        'permalink_url' => 'https://www.facebook.com/page_ujjain_734/posts/999111',
                        'created_time' => '2026-12-02T10:15:00+0000',
                    ],
                    [
                        'id' => 'page_ujjain_734_999222',
                        'story' => 'Ujjain734 shared a local traffic update.',
                        'permalink_url' => 'https://www.facebook.com/page_ujjain_734/posts/999222',
                        'created_time' => '2026-12-02T09:00:00+0000',
                    ],
                ],
            ], 200),
        ]);

        $service = app(FacebookService::class);
        $posts = $service->fetchPagePosts('page_ujjain_734');

        $this->assertCount(2, $posts);
        $this->assertSame('fb_page_ujjain_734_999111', $posts[0]['guid']);
        $this->assertSame('उज्जैन महाकालेश्वर मंदिर में सावन सोमवार पर विशेष भस्म आरती का आयोजन', $posts[0]['title']);
        $this->assertStringContainsString('भक्तों की लंबी कतारें', $posts[0]['original_snippet']);
        $this->assertSame('https://www.facebook.com/page_ujjain_734/posts/999111', $posts[0]['source_url']);
        $this->assertSame('https://example.com/mahakal-fb.jpg', $posts[0]['thumbnail_url']);
        $this->assertSame('fb_page_ujjain_734_999222', $posts[1]['guid']);
        $this->assertSame('Ujjain734 shared a local traffic update.', $posts[1]['title']);

        Http::assertSent(function ($request): bool {
            return str_contains($request->url(), 'page_ujjain_734/posts')
                && ($request->data()['access_token'] ?? null) === 'resolved_page_token_abc';
        });
    }

    public function test_fetch_headlines_command_imports_facebook_page_posts_and_avoids_duplicates(): void
    {
        config(['summarizer.provider' => 'fallback']);

        $ujjainCategory = Category::create([
            'name' => 'उज्जैन समाचार',
            'slug' => 'ujjain-news',
            'is_active' => true,
        ]);

        NewsSource::factory()->create([
            'name' => 'Ujjain Civic Facebook Page',
            'source_type' => NewsSource::TYPE_FACEBOOK_PAGE,
            'feed_url' => 'https://www.facebook.com/ujjaincivic',
            'facebook_page_id' => '8877665544',
            'facebook_page_token' => 'explicit_page_token_secret',
            'default_category_id' => $ujjainCategory->id,
            'active' => true,
        ]);

        Http::fake([
            'https://graph.facebook.com/v19.0/8877665544/posts*' => Http::response([
                'data' => [
                    [
                        'id' => '8877665544_101',
                        'message' => 'उज्जैन में फ्रीगंज ओवरब्रिज निर्माण कार्य की नई समय-सीमा जारी',
                        'full_picture' => 'https://example.com/freeganj.jpg',
                        'permalink_url' => 'https://www.facebook.com/8877665544/posts/101',
                        'created_time' => '2026-12-02T11:00:00+0000',
                    ],
                ],
            ], 200),
        ]);

        $this->artisan('app:fetch-headlines')->assertSuccessful();
        $this->artisan('app:fetch-headlines')->assertSuccessful();

        $this->assertSame(1, ExternalHeadline::where('guid', 'fb_8877665544_101')->count());

        $headline = ExternalHeadline::where('guid', 'fb_8877665544_101')->firstOrFail();
        $this->assertSame('उज्जैन में फ्रीगंज ओवरब्रिज निर्माण कार्य की नई समय-सीमा जारी', $headline->title);
        $this->assertTrue($headline->categories->pluck('slug')->contains('ujjain-news'));
    }

    public function test_social_accounts_page_connects_managed_facebook_page_as_auto_fetching_source(): void
    {
        config(['summarizer.provider' => 'fallback']);

        Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        Category::create([
            'name' => 'उज्जैन समाचार',
            'slug' => 'ujjain-news',
            'is_active' => true,
        ]);

        SocialAccount::create([
            'user_id' => $admin->id,
            'provider' => 'facebook',
            'provider_user_id' => 'fb_admin_1',
            'access_token' => 'fb_user_token_1',
        ]);

        Http::fake([
            'https://graph.facebook.com/v19.0/me/accounts*' => Http::response([
                'data' => [
                    [
                        'id' => '5544332211',
                        'name' => 'Ujjain Live Updates',
                        'access_token' => 'live_page_token_55',
                    ],
                ],
            ], 200),
            'https://graph.facebook.com/v19.0/5544332211/posts*' => Http::response([
                'data' => [
                    [
                        'id' => '5544332211_77',
                        'message' => 'शिप्रा नदी तट पर आरती में जुटे उज्जैन के नागरिक',
                        'permalink_url' => 'https://www.facebook.com/5544332211/posts/77',
                        'created_time' => '2026-12-02T12:00:00+0000',
                    ],
                ],
            ], 200),
        ]);

        Livewire::actingAs($admin)
            ->test(SocialAccounts::class)
            ->call('syncFacebookPageAsNewsSource', '5544332211')
            ->assertHasNoErrors();

        $source = NewsSource::where('facebook_page_id', '5544332211')->first();
        $this->assertNotNull($source);
        $this->assertSame(NewsSource::TYPE_FACEBOOK_PAGE, $source->source_type);
        $this->assertSame('Ujjain Live Updates (Facebook)', $source->name);
        $this->assertTrue($source->active);
        $this->assertSame(1, ExternalHeadline::where('guid', 'fb_5544332211_77')->count());
    }
}
