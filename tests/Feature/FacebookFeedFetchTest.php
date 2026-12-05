<?php

namespace Tests\Feature;

use App\Filament\Pages\SocialAccounts;
use App\Filament\Resources\ArticleResource\Pages\EditArticle;
use App\Filament\Resources\ExternalHeadlineResource\Pages\ManageExternalHeadlines;
use App\Models\Article;
use App\Models\Category;
use App\Models\ExternalHeadline;
use App\Models\NewsSource;
use App\Models\SocialAccount;
use App\Models\User;
use App\Services\FacebookService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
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
        Role::firstOrCreate(['name' => 'Editor', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Author', 'guard_name' => 'web']);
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

    public function test_fetch_headlines_imports_ujjainwale_group_rss_feed_with_embedded_image_thumbnail(): void
    {
        config(['summarizer.provider' => 'fallback']);

        $source = NewsSource::where('name', 'Ujjainwale FB')->firstOrFail();
        $source->update([
            'feed_url' => 'https://rss.app/feeds/ujjainwale-group.xml',
            'active' => true,
        ]);

        $rssXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>UjjainWale Facebook Group</title>
    <link>https://www.facebook.com/groups/UjjainWale</link>
    <item>
      <guid>https://www.facebook.com/groups/UjjainWale/permalink/123456789/</guid>
      <title>उज्जैनवाले ग्रुप: रामघाट पर संध्या आरती में उमड़ा जनसैलाब</title>
      <link>https://www.facebook.com/groups/UjjainWale/permalink/123456789/</link>
      <pubDate>Wed, 02 Dec 2026 11:30:00 +0000</pubDate>
      <description><![CDATA[<p>उज्जैन में शाम की शिप्रा आरती का मनमोहक दृश्य।</p><img src="https://example.com/group-photo.jpg" alt="Ramghat">]]></description>
    </item>
  </channel>
</rss>
XML;

        Http::fake([
            'https://rss.app/feeds/ujjainwale-group.xml' => Http::response($rssXml, 200, [
                'Content-Type' => 'application/xml; charset=UTF-8',
            ]),
        ]);

        $this->artisan('app:fetch-headlines')->assertSuccessful();

        $headline = ExternalHeadline::where('news_source_id', $source->id)->first();
        $this->assertNotNull($headline);
        $this->assertSame('उज्जैनवाले ग्रुप: रामघाट पर संध्या आरती में उमड़ा जनसैलाब', $headline->title);
        $this->assertSame('https://example.com/group-photo.jpg', $headline->thumbnail_url);
        $this->assertStringContainsString('शिप्रा आरती', $headline->original_snippet);
    }

    public function test_homepage_displays_ujjainwale_fb_section_without_duplicating_other_sections(): void
    {
        $fbSource = NewsSource::where('name', 'Ujjainwale FB')->firstOrFail();
        $regularSource = NewsSource::factory()->create(['name' => 'Bhasker']);

        $fbPost = ExternalHeadline::create([
            'news_source_id' => $fbSource->id,
            'title' => 'Ujjainwale FB Exclusive Community Update',
            'original_snippet' => 'Posted inside UjjainWale group.',
            'source_url' => 'https://www.facebook.com/groups/UjjainWale/posts/555',
            'guid' => 'fb-group-post-555',
            'published_at' => now(),
            'fetched_at' => now(),
        ]);

        $regularHeadline = ExternalHeadline::create([
            'news_source_id' => $regularSource->id,
            'title' => 'उज्जैन नगर निगम बजट सत्र शुरू',
            'source_url' => 'https://example.com/regular-news',
            'guid' => 'regular-news-1',
            'published_at' => now()->subMinute(),
            'fetched_at' => now(),
        ]);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Ujjainwale FB');
        $response->assertSee('https://www.facebook.com/groups/UjjainWale', false);
        $response->assertSee($fbPost->title);
        $response->assertViewHas('ujjainwaleFbHeadlines', fn ($items) => $items->pluck('id')->contains($fbPost->id));
        $response->assertViewHas('heroItems', fn ($items) => ! $items->whereInstanceOf(ExternalHeadline::class)->pluck('id')->contains($fbPost->id));
        $response->assertViewHas('breakingNews', fn ($items) => ! $items->pluck('id')->contains($fbPost->id));
        $response->assertViewHas('latestHeadlines', fn ($items) => ! $items->pluck('id')->contains($fbPost->id));
        $this->assertNotNull($regularHeadline);
    }

    public function test_trending_page_filters_ujjainwale_fb_source(): void
    {
        $fbSource = NewsSource::where('name', 'Ujjainwale FB')->firstOrFail();
        $regularSource = NewsSource::factory()->create(['name' => 'Dainik']);

        ExternalHeadline::create([
            'news_source_id' => $fbSource->id,
            'title' => 'Ujjainwale FB Community Alert',
            'source_url' => 'https://www.facebook.com/groups/UjjainWale/posts/900',
            'guid' => 'fb-filter-900',
            'published_at' => now(),
            'fetched_at' => now(),
        ]);

        ExternalHeadline::create([
            'news_source_id' => $regularSource->id,
            'title' => 'General Newspaper Headline',
            'source_url' => 'https://example.com/general',
            'guid' => 'general-filter-901',
            'published_at' => now(),
            'fetched_at' => now(),
        ]);

        $response = $this->get(route('external.index', ['source' => 'facebook']));

        $response->assertStatus(200);
        $response->assertSee('Ujjainwale FB Community Alert');
        $response->assertDontSee('General Newspaper Headline');
    }

    public function test_fetch_headlines_caches_facebook_cdn_images_locally_and_updates_existing_rows(): void
    {
        config(['summarizer.provider' => 'fallback']);
        Storage::fake('public');

        $fbSource = NewsSource::where('name', 'Ujjainwale FB')->firstOrFail();
        $fbSource->update([
            'feed_url' => 'https://rss.app/feeds/ujjainwale-fbcdn-test.xml',
            'active' => true,
        ]);

        $fbCdnUrl = 'https://scontent.fccu2-3.fna.fbcdn.net/v/photo-123.jpg';
        $guid = 'fb-cdn-guid-123';

        $existing = ExternalHeadline::create([
            'news_source_id' => $fbSource->id,
            'title' => 'Cached Photo Post',
            'source_url' => 'https://www.facebook.com/groups/UjjainWale/posts/123',
            'thumbnail_url' => $fbCdnUrl,
            'guid' => $guid,
            'published_at' => now(),
            'fetched_at' => now(),
        ]);

        $rssXml = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0" xmlns:media="http://search.yahoo.com/mrss/">
  <channel>
    <title>UjjainWale Facebook Group</title>
    <item>
      <guid>{$guid}</guid>
      <title>Cached Photo Post</title>
      <link>https://www.facebook.com/groups/UjjainWale/posts/123</link>
      <pubDate>Wed, 02 Dec 2026 11:30:00 +0000</pubDate>
      <description><![CDATA[<img src="{$fbCdnUrl}" /><div>Updated description</div>]]></description>
    </item>
  </channel>
</rss>
XML;

        Http::fake([
            'https://rss.app/feeds/ujjainwale-fbcdn-test.xml' => Http::response($rssXml, 200, ['Content-Type' => 'application/xml']),
            $fbCdnUrl => Http::response('fake-jpeg-bytes', 200, ['Content-Type' => 'image/jpeg']),
        ]);

        $this->artisan('app:fetch-headlines', ['--source' => $fbSource->id])
            ->expectsOutputToContain('Found 1 active sources.')
            ->assertSuccessful();

        $existing->refresh();
        $expectedRelative = 'headlines/'.sha1($guid).'.jpg';

        $this->assertSame('/storage/app/public/'.$expectedRelative, $existing->thumbnail_url);
        Storage::disk('public')->assertExists($expectedRelative);
    }

    public function test_normalizes_and_sanitizes_facebook_embed_codes_and_urls(): void
    {
        $iframeEmbed = '<iframe src="https://www.facebook.com/plugins/post.php?href=https%3A%2F%2Fwww.facebook.com%2Fgroups%2FUjjainWale%2Fposts%2F2739506799824513%2F&amp;show_text=true&amp;width=500" width="500" height="400"></iframe>';
        $divEmbed = '<div id="fb-root"></div><script src="https://connect.facebook.net/en_US/sdk.js"></script><div class="fb-post" data-href="https://www.facebook.com/groups/UjjainWale/posts/2739506799824513/" data-width="500"></div>';
        $directUrl = 'https://www.facebook.com/groups/UjjainWale/posts/2739506799824513/';

        $normalizedIframe = ExternalHeadline::normalizeFacebookEmbed($iframeEmbed);
        $this->assertNotNull($normalizedIframe);
        $this->assertStringStartsWith('https://www.facebook.com/plugins/post.php?', $normalizedIframe);
        $this->assertSame(
            'https://www.facebook.com/groups/UjjainWale/posts/2739506799824513/',
            ExternalHeadline::extractFacebookPostUrl($iframeEmbed)
        );

        $normalizedDiv = ExternalHeadline::normalizeFacebookEmbed($divEmbed);
        $this->assertNotNull($normalizedDiv);
        $this->assertStringStartsWith('https://www.facebook.com/plugins/post.php?', $normalizedDiv);
        $this->assertSame(
            'https://www.facebook.com/groups/UjjainWale/posts/2739506799824513/',
            ExternalHeadline::extractFacebookPostUrl($divEmbed)
        );

        $normalizedUrl = ExternalHeadline::normalizeFacebookEmbed($directUrl);
        $this->assertNotNull($normalizedUrl);
        $this->assertStringStartsWith('https://www.facebook.com/plugins/post.php?', $normalizedUrl);

        $this->assertNull(ExternalHeadline::normalizeFacebookEmbed('<script>alert(1)</script><iframe src="https://evil.com/phish"></iframe>'));
    }

    public function test_admin_can_embed_public_ujjainwale_group_post_and_render_on_homepage_and_detail(): void
    {
        Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Editor', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Author', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $fbSource = NewsSource::where('name', 'Ujjainwale FB')->firstOrFail();

        $embedCode = '<iframe src="https://www.facebook.com/plugins/post.php?href=https%3A%2F%2Fwww.facebook.com%2Fgroups%2FUjjainWale%2Fposts%2F2739506799824513%2F&show_text=true&width=500" width="500" height="400"></iframe>';

        Livewire::actingAs($admin)
            ->test(ManageExternalHeadlines::class)
            ->callAction('embed_fb_post', data: [
                'news_source_id' => $fbSource->id,
                'title' => 'UjjainWale Embedded Civic Update',
                'embed_html' => $embedCode,
            ])
            ->assertHasNoActionErrors();

        $headline = ExternalHeadline::where('title', 'UjjainWale Embedded Civic Update')->first();
        $this->assertNotNull($headline);
        $this->assertSame('https://www.facebook.com/groups/UjjainWale/posts/2739506799824513/', $headline->source_url);
        $this->assertStringStartsWith('https://www.facebook.com/plugins/post.php?', (string) $headline->facebook_embed_src);

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Ujjainwale FB')
            ->assertSee('https://www.facebook.com/plugins/post.php?', false);

        $this->get(route('external.show', $headline))
            ->assertStatus(200)
            ->assertSee('https://www.facebook.com/plugins/post.php?', false);
    }

    public function test_fetch_headlines_decodes_html_entities_in_fb_cdn_urls_and_repairs_existing_rows(): void
    {
        config(['summarizer.provider' => 'fallback']);
        Storage::fake('public');

        $fbSource = NewsSource::where('name', 'Ujjainwale FB')->firstOrFail();
        $fbSource->update([
            'feed_url' => 'https://rss.app/feeds/ujjainwale-entities-test.xml',
            'active' => true,
        ]);

        $decodedUrl = 'https://scontent.flko7-3.fna.fbcdn.net/v/photo-777.jpg?stp=dst-jpg_tt6&_nc_cat=103&oh=valid';
        $doubleEncodedUrl = 'https://scontent.flko7-3.fna.fbcdn.net/v/photo-777.jpg?stp=dst-jpg_tt6&amp;amp;_nc_cat=103&amp;amp;oh=valid';
        $existingGuid = 'old-broken-fb-guid-888';

        $brokenRow = ExternalHeadline::create([
            'news_source_id' => $fbSource->id,
            'title' => 'Old Broken FB Thumb Row',
            'source_url' => 'https://www.facebook.com/groups/UjjainWale/posts/888',
            'thumbnail_url' => $doubleEncodedUrl,
            'guid' => $existingGuid,
            'published_at' => now(),
            'fetched_at' => now(),
        ]);

        $newGuid = 'new-media-content-fb-guid-999';
        $rssXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0" xmlns:media="http://search.yahoo.com/mrss/">
  <channel>
    <title>UjjainWale Facebook Group</title>
    <item>
      <guid>new-media-content-fb-guid-999</guid>
      <title>Fresh FB Group Photo</title>
      <link>https://www.facebook.com/groups/UjjainWale/posts/999</link>
      <pubDate>Sat, 05 Dec 2026 04:19:25 GMT</pubDate>
      <description><![CDATA[House for sell in Ujjain]]></description>
      <media:content medium="image" url="https://scontent.flko7-3.fna.fbcdn.net/v/photo-777.jpg?stp=dst-jpg_tt6&amp;_nc_cat=103&amp;oh=valid" />
    </item>
  </channel>
</rss>
XML;

        Http::fake([
            'https://rss.app/feeds/ujjainwale-entities-test.xml' => Http::response($rssXml, 200, ['Content-Type' => 'application/xml']),
            $decodedUrl => Http::response('fake-jpeg-bytes', 200, ['Content-Type' => 'image/jpeg']),
        ]);

        $this->artisan('app:fetch-headlines', ['--source' => $fbSource->id])->assertSuccessful();

        $brokenRow->refresh();
        $freshRow = ExternalHeadline::where('guid', $newGuid)->firstOrFail();

        $this->assertSame('/storage/app/public/headlines/'.sha1($existingGuid).'.jpg', $brokenRow->thumbnail_url);
        $this->assertSame('/storage/app/public/headlines/'.sha1($newGuid).'.jpg', $freshRow->thumbnail_url);
        Storage::disk('public')->assertExists('headlines/'.sha1($existingGuid).'.jpg');
        Storage::disk('public')->assertExists('headlines/'.sha1($newGuid).'.jpg');
    }

    public function test_imageless_facebook_posts_display_default_brand_image_cleanly(): void
    {
        $fbSource = NewsSource::where('name', 'Ujjainwale FB')->firstOrFail();

        ExternalHeadline::create([
            'news_source_id' => $fbSource->id,
            'title' => 'Text Only UjjainWale Post',
            'original_snippet' => 'मकान बिकाऊ है कीमत 26 लाख',
            'source_url' => 'https://www.facebook.com/groups/UjjainWale/posts/1234',
            'thumbnail_url' => null,
            'guid' => 'text-only-fb-1234',
            'published_at' => now(),
            'fetched_at' => now(),
        ]);

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Text Only UjjainWale Post')
            ->assertSee('images/ujjain-wale.jpeg', false);

        $this->get(route('external.index', ['source' => 'facebook']))
            ->assertStatus(200)
            ->assertSee('Text Only UjjainWale Post')
            ->assertSee('images/ujjain-wale.jpeg', false);
    }

    public function test_overflow_facebook_posts_never_spill_into_latest_ujjain_headlines_breaking_or_hero(): void
    {
        $ujjainCategory = Category::firstOrCreate(
            ['slug' => 'ujjain-news'],
            ['name' => 'उज्जैन समाचार', 'is_active' => true]
        );

        $fbSource = NewsSource::where('name', 'Ujjainwale FB')->firstOrFail();
        $regularSource = NewsSource::factory()->create(['name' => 'bhasker']);

        $allFbIds = [];
        for ($i = 1; $i <= 10; $i++) {
            $post = ExternalHeadline::create([
                'news_source_id' => $fbSource->id,
                'title' => "उज्जैन Facebook Post #{$i}",
                'original_snippet' => "उज्जैन शहर की पोस्ट #{$i}",
                'source_url' => "https://www.facebook.com/groups/UjjainWale/posts/{$i}",
                'guid' => "fb-overflow-{$i}",
                'published_at' => now()->subMinutes($i),
                'fetched_at' => now(),
            ]);
            $post->categories()->attach($ujjainCategory->id);
            $allFbIds[] = $post->id;
        }

        for ($i = 1; $i <= 15; $i++) {
            $news = ExternalHeadline::create([
                'news_source_id' => $regularSource->id,
                'title' => "उज्जैन समाचार मुख्य खबर #{$i}",
                'source_url' => "https://example.com/news-{$i}",
                'guid' => "regular-ujjain-{$i}",
                'published_at' => now()->subMinutes(20 + $i),
                'fetched_at' => now(),
            ]);
            $news->categories()->attach($ujjainCategory->id);
        }

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertViewHas('ujjainwaleFbHeadlines', fn ($items) => $items->count() === 6);
        $response->assertViewHas('heroItems', fn ($items) => $items->whereInstanceOf(ExternalHeadline::class)->pluck('id')->intersect($allFbIds)->isEmpty());
        $response->assertViewHas('breakingNews', fn ($items) => $items->pluck('id')->intersect($allFbIds)->isEmpty());
        $response->assertViewHas('latestHeadlines', fn ($items) => $items->pluck('id')->intersect($allFbIds)->isEmpty());
    }

    public function test_publishing_article_with_post_to_facebook_posts_to_all_configured_facebook_pages(): void
    {
        config([
            'services.facebook.page_id' => 'env_page_111',
            'services.facebook.page_access_token' => 'env_token_111',
        ]);

        NewsSource::factory()->create([
            'name' => 'Secondary Page (Facebook)',
            'source_type' => NewsSource::TYPE_FACEBOOK_PAGE,
            'facebook_page_id' => 'source_page_222',
            'facebook_page_token' => 'source_token_222',
            'active' => true,
        ]);

        Http::fake([
            'https://graph.facebook.com/v19.0/env_page_111/feed' => Http::response(['id' => 'env_page_111_1'], 200),
            'https://graph.facebook.com/v19.0/source_page_222/feed' => Http::response(['id' => 'source_page_222_1'], 200),
        ]);

        $author = User::factory()->create();

        $article = Article::create([
            'author_id' => $author->id,
            'title' => 'Ujjain Heritage Corridor Update',
            'dek' => 'Major pedestrian plaza opens near Mahakal Lok.',
            'body' => '<p>Full report content here.</p>',
            'status' => 'published',
            'post_to_facebook' => true,
        ]);

        $this->assertTrue($article->fresh()->posted_to_facebook);

        Http::assertSent(fn ($request): bool => str_contains($request->url(), 'env_page_111/feed')
            && ($request->data()['access_token'] ?? null) === 'env_token_111');

        Http::assertSent(fn ($request): bool => str_contains($request->url(), 'source_page_222/feed')
            && ($request->data()['access_token'] ?? null) === 'source_token_222');
    }

    public function test_edit_article_post_to_fb_action_auto_discovers_connected_social_account_page(): void
    {
        config([
            'services.facebook.page_id' => null,
            'services.facebook.page_access_token' => null,
        ]);

        Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Editor', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Author', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        SocialAccount::create([
            'user_id' => $admin->id,
            'provider' => 'facebook',
            'provider_user_id' => 'fb_admin_99',
            'access_token' => 'fb_user_token_99',
        ]);

        $article = Article::create([
            'author_id' => $admin->id,
            'title' => 'Shipra Cleanliness Drive Launches',
            'dek' => 'Volunteers gather at Ramghat this morning.',
            'body' => '<p>Cleanliness drive details.</p>',
            'status' => 'published',
            'post_to_facebook' => false,
        ]);

        Http::fake([
            'https://graph.facebook.com/v19.0/me/accounts*' => Http::response([
                'data' => [
                    [
                        'id' => 'discovered_page_777',
                        'name' => 'Ujjain734 Official',
                        'access_token' => 'discovered_token_777',
                    ],
                ],
            ], 200),
            'https://graph.facebook.com/v19.0/discovered_page_777/feed' => Http::response(['id' => 'discovered_page_777_10'], 200),
        ]);

        Livewire::actingAs($admin)
            ->test(EditArticle::class, ['record' => $article->getRouteKey()])
            ->callAction('share_to_facebook')
            ->assertHasNoActionErrors();

        $this->assertTrue($article->fresh()->posted_to_facebook);

        Http::assertSent(fn ($request): bool => str_contains($request->url(), 'discovered_page_777/feed')
            && ($request->data()['access_token'] ?? null) === 'discovered_token_777');
    }

    public function test_rss_fetch_extracts_and_displays_facebook_poster_name(): void
    {
        config(['summarizer.provider' => 'fallback']);

        $fbSource = NewsSource::where('name', 'Ujjainwale FB')->firstOrFail();
        $fbSource->update([
            'feed_url' => 'https://rss.app/feeds/ujjainwale-author-test.xml',
            'active' => true,
        ]);

        $existingHeadline = ExternalHeadline::create([
            'news_source_id' => $fbSource->id,
            'author_name' => null,
            'title' => 'उज्जैन का एकमात्र कंपनी ऑथराइज्ड',
            'original_snippet' => 'उज्जैन का एकमात्र कंपनी ऑथराइज्ड स्टोर',
            'source_url' => 'https://www.facebook.com/groups/UjjainWale/posts/2222',
            'guid' => 'existing-author-guid-2222',
            'published_at' => now()->subMinute(),
            'fetched_at' => now()->subMinute(),
        ]);

        $rssXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<rss xmlns:dc="http://purl.org/dc/elements/1.1/" version="2.0">
  <channel>
    <title>Ujjain Wale</title>
    <item>
      <guid>new-author-guid-1111</guid>
      <title>House for sell 10*50</title>
      <link>https://www.facebook.com/groups/UjjainWale/posts/1111</link>
      <dc:creator><![CDATA[Nihal Binjwa]]></dc:creator>
      <pubDate>Sat, 05 Dec 2026 04:19:25 GMT</pubDate>
      <description><![CDATA[House for sell in Ujjain]]></description>
    </item>
    <item>
      <guid>existing-author-guid-2222</guid>
      <title>उज्जैन का एकमात्र कंपनी ऑथराइज्ड</title>
      <link>https://www.facebook.com/groups/UjjainWale/posts/2222</link>
      <dc:creator><![CDATA[Insaaf Patel]]></dc:creator>
      <pubDate>Sat, 05 Dec 2026 04:18:25 GMT</pubDate>
      <description><![CDATA[उज्जैन का एकमात्र कंपनी ऑथराइज्ड स्टोर]]></description>
    </item>
  </channel>
</rss>
XML;

        Http::fake([
            'https://rss.app/feeds/ujjainwale-author-test.xml' => Http::response($rssXml, 200, ['Content-Type' => 'application/xml']),
        ]);

        $this->artisan('app:fetch-headlines', ['--source' => $fbSource->id])->assertSuccessful();

        $freshPost = ExternalHeadline::where('guid', 'new-author-guid-1111')->firstOrFail();
        $existingHeadline->refresh();

        $this->assertSame('Nihal Binjwa', $freshPost->author_name);
        $this->assertSame('Insaaf Patel', $existingHeadline->author_name);

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Nihal Binjwa')
            ->assertSee('Insaaf Patel')
            ->assertSee('View the Post');

        $this->get(route('external.index', ['source' => 'facebook']))
            ->assertStatus(200)
            ->assertSee('Nihal Binjwa')
            ->assertSee('View the Post');

        $this->get(route('external.show', $freshPost))
            ->assertStatus(200)
            ->assertSee('Nihal Binjwa')
            ->assertSee('View the Post');
    }
}
