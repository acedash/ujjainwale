<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\ExternalHeadline;
use App\Models\NewsSource;
use App\Services\HeadlineCategorizerService;
use App\Services\HeadlineSummarizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExternalHeadlinesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic feature test example.
     */
    public function test_summarizer_falls_back_to_title_when_provider_is_fallback(): void
    {
        config(['summarizer.provider' => 'fallback']);

        $summarizer = new HeadlineSummarizer;

        $title = 'Test Headline';
        $summary = $summarizer->summarize($title);

        $this->assertEquals($title, $summary);
    }

    public function test_auto_categorizes_mahakal_headline_into_dharma_culture(): void
    {
        $source = NewsSource::factory()->create();
        $headline = ExternalHeadline::create([
            'news_source_id' => $source->id,
            'title' => 'उज्जैन महाकाल मंदिर में भस्म आरती के दौरान उमड़ा श्रद्धालुओं का जनसैलाब',
            'source_url' => 'https://example.com/mahakal-news',
            'guid' => 'test-guid-1',
            'published_at' => now(),
            'fetched_at' => now(),
        ]);

        $service = app(HeadlineCategorizerService::class);
        $service->categorize($headline);

        $this->assertTrue(
            $headline->fresh()->categories->pluck('name')->contains('धर्म एवं संस्कृति')
        );
    }

    public function test_auto_categorizes_crime_headline(): void
    {
        $source = NewsSource::factory()->create();
        $headline = ExternalHeadline::create([
            'news_source_id' => $source->id,
            'title' => 'उज्जैन पुलिस ने चोरी के मामले में दो आरोपियों को किया गिरफ्तार',
            'source_url' => 'https://example.com/crime-news',
            'guid' => 'test-guid-2',
            'published_at' => now(),
            'fetched_at' => now(),
        ]);

        $service = app(HeadlineCategorizerService::class);
        $service->categorize($headline);

        $this->assertTrue(
            $headline->fresh()->categories->pluck('name')->contains('अपराध एवं सुरक्षा')
        );
    }

    public function test_categorize_headlines_artisan_command(): void
    {
        $source = NewsSource::factory()->create();
        ExternalHeadline::create([
            'news_source_id' => $source->id,
            'title' => 'उज्जैन में आज का मौसम: हल्की बारिश और बादलों का डेरा',
            'source_url' => 'https://example.com/weather-news',
            'guid' => 'test-guid-3',
            'published_at' => now(),
            'fetched_at' => now(),
        ]);

        $this->artisan('app:categorize-headlines')
            ->expectsOutputToContain('Starting automated headline categorization')
            ->expectsOutputToContain('Successfully categorized')
            ->assertExitCode(0);
    }

    public function test_auto_categorizes_into_ujjain_news_category(): void
    {
        $source = NewsSource::factory()->create();
        $headline = ExternalHeadline::create([
            'news_source_id' => $source->id,
            'title' => 'उज्जैन के फ्रीगंज में नया ट्रैफिक प्लान लागू, वाहन चालकों को राहत',
            'source_url' => 'https://example.com/ujjain-traffic',
            'guid' => 'test-guid-traffic-1',
            'published_at' => now(),
            'fetched_at' => now(),
        ]);

        $service = app(HeadlineCategorizerService::class);
        $service->categorize($headline);

        $freshCats = $headline->fresh()->categories->pluck('slug');
        $this->assertTrue($freshCats->contains('ujjain-news'));
    }

    public function test_external_news_index_can_be_filtered_by_category(): void
    {
        $source = NewsSource::factory()->create();
        $ujjainCat = Category::firstOrCreate(['slug' => 'ujjain-news'], ['name' => 'उज्जैन समाचार', 'type' => 'both']);
        $otherCat = Category::firstOrCreate(['slug' => 'sports-news'], ['name' => 'खेल', 'type' => 'both']);

        $ujjainHeadline = ExternalHeadline::create([
            'news_source_id' => $source->id,
            'title' => 'उज्जैन स्मार्ट सिटी प्रोजेक्ट का नया चरण शुरू',
            'source_url' => 'https://example.com/ujjain-smart-city',
            'guid' => 'test-guid-sc-1',
            'published_at' => now(),
            'fetched_at' => now(),
        ]);
        $ujjainHeadline->categories()->attach($ujjainCat->id);

        $otherHeadline = ExternalHeadline::create([
            'news_source_id' => $source->id,
            'title' => 'क्रिकेट मैच में भारत की शानदार जीत',
            'source_url' => 'https://example.com/cricket-win',
            'guid' => 'test-guid-cricket-1',
            'published_at' => now(),
            'fetched_at' => now(),
        ]);
        $otherHeadline->categories()->attach($otherCat->id);

        $response = $this->get(route('external.index', ['category' => 'ujjain-news']));
        $response->assertStatus(200);
        $response->assertSee('उज्जैन स्मार्ट सिटी प्रोजेक्ट');
        $response->assertDontSee('क्रिकेट मैच में भारत की शानदार जीत');
    }

    public function test_external_headline_show_page_renders_formatted_briefing_layout(): void
    {
        $source = NewsSource::factory()->create(['name' => 'bhasker']);

        $headline = ExternalHeadline::create([
            'news_source_id' => $source->id,
            'title' => 'उज्जैन में नई ट्रैफिक व्यवस्था शुरू',
            'original_snippet' => 'पहला वाक्य उज्जैन के बारे में है। दूसरा वाक्य यातायात नियमों से जुड़ा है। तीसरा वाक्य पुलिस प्रशासन के बारे में है। चौथा वाक्य नागरिकों की सुविधा के लिए है। पांचवां वाक्य प्रमुख चौराहों के बारे में है। छठा वाक्य पार्किंग व्यवस्था से जुड़ा है। सातवां वाक्य आगे के विस्तार के बारे में है।',
            'source_url' => 'https://example.com/bhasker-report',
            'guid' => 'test-guid-show-1',
            'published_at' => now(),
            'fetched_at' => now(),
        ]);

        $response = $this->get(route('external.show', $headline));

        $response->assertStatus(200);
        $response->assertSee('उज्जैन में नई ट्रैफिक व्यवस्था शुरू');
        $response->assertSee('पहला वाक्य उज्जैन के बारे में है।');
        $response->assertSee('छठा वाक्य पार्किंग व्यवस्था से जुड़ा है।');
        $response->assertDontSee('सातवां वाक्य आगे के विस्तार के बारे में है।');
        $response->assertSee('Read Full Story on bhasker');
        $response->assertSee('Read on bhasker');
        $response->assertSee('Live News');
        $response->assertSee('article-prose');
    }

    public function test_homepage_hero_prioritizes_latest_news_over_older_articles(): void
    {
        $source = NewsSource::factory()->create(['name' => 'bhasker']);

        for ($i = 1; $i <= 5; $i++) {
            ExternalHeadline::create([
                'news_source_id' => $source->id,
                'title' => "Today Breaking News {$i}",
                'source_url' => "https://example.com/today-{$i}",
                'guid' => "today-guid-{$i}",
                'published_at' => now()->subMinutes($i),
                'fetched_at' => now(),
            ]);
        }

        Article::factory()->create([
            'title' => 'Latest Blog Story',
            'status' => 'published',
            'published_at' => now()->subDays(5),
        ]);

        Article::factory()->create([
            'title' => 'Second Latest Blog Story',
            'status' => 'published',
            'published_at' => now()->subDays(10),
        ]);

        Article::factory()->create([
            'title' => 'Older Blog Story',
            'status' => 'published',
            'published_at' => now()->subYears(2),
        ]);

        $response = $this->get('/');

        $response->assertStatus(200);
        $heroItems = $response->viewData('heroItems');
        $this->assertCount(6, $heroItems);
        $this->assertEquals('Today Breaking News 1', $heroItems->first()->title);
        $this->assertTrue($heroItems->pluck('title')->contains('Latest Blog Story'));
        $this->assertTrue($heroItems->pluck('title')->contains('Second Latest Blog Story'));
        $this->assertFalse($heroItems->pluck('title')->contains('Older Blog Story'));
    }

    public function test_homepage_breaking_news_shows_ujjain_only_and_no_duplicates_exist(): void
    {
        $source = NewsSource::factory()->create(['name' => 'bhasker']);
        $ujjainCategory = Category::firstOrCreate(
            ['slug' => 'ujjain-news'],
            ['name' => 'उज्जैन समाचार', 'type' => 'both']
        );

        // 4 newest non-Ujjain news items (will fill Hero slots, must NOT appear in Breaking or Latest Ujjain)
        for ($i = 1; $i <= 4; $i++) {
            ExternalHeadline::create([
                'news_source_id' => $source->id,
                'title' => "Gwalior City Report {$i}",
                'original_snippet' => "Report from Gwalior district {$i}",
                'source_url' => "https://example.com/gwalior-{$i}",
                'guid' => "gwalior-guid-{$i}",
                'published_at' => now()->subMinutes($i),
                'fetched_at' => now(),
            ]);
        }

        // 12 Ujjain-related headlines (6 for Breaking News + 6 for Latest Ujjain Headlines)
        for ($i = 1; $i <= 12; $i++) {
            $headline = ExternalHeadline::create([
                'news_source_id' => $source->id,
                'title' => "उज्जैन महाकाल अपडेट {$i}",
                'original_snippet' => "उज्जैन शहर की ताजा खबर {$i}",
                'source_url' => "https://example.com/ujjain-{$i}",
                'guid' => "ujjain-guid-{$i}",
                'published_at' => now()->subMinutes(10 + $i),
                'fetched_at' => now(),
            ]);
            $headline->categories()->attach($ujjainCategory->id);
        }

        // Extra non-Ujjain older news that must be excluded from Breaking News & Latest Ujjain Headlines
        ExternalHeadline::create([
            'news_source_id' => $source->id,
            'title' => 'Chhatarpur Unrelated Crime Update',
            'original_snippet' => 'Happened in Chhatarpur.',
            'source_url' => 'https://example.com/chhatarpur',
            'guid' => 'chhatarpur-guid-1',
            'published_at' => now()->subMinutes(11),
            'fetched_at' => now(),
        ]);

        // 6 Blog articles (2 in Hero, 4 in Stories without duplicating)
        for ($i = 1; $i <= 6; $i++) {
            Article::factory()->create([
                'title' => "Editorial Story {$i}",
                'status' => 'published',
                'published_at' => now()->subDays($i),
            ]);
        }

        $response = $this->get('/');
        $response->assertStatus(200);

        $heroIds = $response->viewData('heroItems')->whereInstanceOf(ExternalHeadline::class)->pluck('id')->all();
        $breakingIds = $response->viewData('breakingNews')->pluck('id')->all();
        $latestIds = $response->viewData('latestHeadlines')->pluck('id')->all();

        // Breaking News & Latest Ujjain Headlines only contain Ujjain news
        $this->assertCount(6, $breakingIds);
        $this->assertCount(6, $latestIds);
        $this->assertFalse($response->viewData('breakingNews')->pluck('title')->contains('Chhatarpur Unrelated Crime Update'));
        $this->assertFalse($response->viewData('latestHeadlines')->pluck('title')->contains('Chhatarpur Unrelated Crime Update'));

        // Zero duplicates across Hero, Breaking News, and Latest Ujjain Headlines
        $this->assertEmpty(array_intersect($heroIds, $breakingIds));
        $this->assertEmpty(array_intersect($heroIds, $latestIds));
        $this->assertEmpty(array_intersect($breakingIds, $latestIds));

        // Zero duplicate Articles between Hero Carousel and Stories section
        $heroArticleIds = $response->viewData('heroItems')->whereInstanceOf(Article::class)->pluck('id')->all();
        $storyIds = $response->viewData('stories')->pluck('id')->all();
        $this->assertCount(4, $storyIds);
        $this->assertEmpty(array_intersect($heroArticleIds, $storyIds));
    }

    public function test_homepage_deduplicates_repeated_titles_from_different_rows(): void
    {
        $source = NewsSource::factory()->create(['name' => 'bhasker']);

        // 4 unique non-Ujjain items for Hero
        for ($i = 1; $i <= 4; $i++) {
            ExternalHeadline::create([
                'news_source_id' => $source->id,
                'title' => "Hero Story {$i}",
                'source_url' => "https://example.com/hero-{$i}",
                'guid' => "hero-dedup-{$i}",
                'published_at' => now()->subMinutes($i),
                'fetched_at' => now(),
            ]);
        }

        // 2 published Blog stories so Hero fills with 4 Hero Stories + 2 Blog Stories
        Article::factory()->count(2)->create([
            'status' => 'published',
            'published_at' => now()->subDays(1),
        ]);

        // Duplicate Ujjain headline stored twice under different GUIDs (e.g. Bhasker updated post)
        $dupTitle = 'भस्म आरती में शामिल हुए केंद्रीय मंत्री एचडी कुमारस्वामी:महाकाल के किए दर्शन';
        ExternalHeadline::create([
            'news_source_id' => $source->id,
            'title' => $dupTitle,
            'source_url' => 'https://example.com/dup-1',
            'guid' => 'dup-guid-1',
            'published_at' => now()->subMinutes(10),
            'fetched_at' => now(),
        ]);
        ExternalHeadline::create([
            'news_source_id' => $source->id,
            'title' => $dupTitle,
            'source_url' => 'https://example.com/dup-2',
            'guid' => 'dup-guid-2',
            'published_at' => now()->subMinutes(11),
            'fetched_at' => now(),
        ]);

        // 12 more distinct Ujjain headlines
        for ($i = 1; $i <= 12; $i++) {
            ExternalHeadline::create([
                'news_source_id' => $source->id,
                'title' => "उज्जैन अन्य ताजा खबर #{$i}",
                'source_url' => "https://example.com/unique-{$i}",
                'guid' => "unique-ujjain-{$i}",
                'published_at' => now()->subMinutes(12 + $i),
                'fetched_at' => now(),
            ]);
        }

        $response = $this->get('/');
        $response->assertStatus(200);

        $allRenderedTitles = $response->viewData('breakingNews')
            ->concat($response->viewData('latestHeadlines'))
            ->pluck('title');

        $this->assertSame(
            1,
            $allRenderedTitles->filter(fn (string $t): bool => $t === $dupTitle)->count()
        );
    }

    public function test_fetch_headlines_skips_creating_duplicate_row_when_rss_guid_changes_for_same_title(): void
    {
        config(['summarizer.provider' => 'fallback']);

        $source = NewsSource::factory()->create([
            'name' => 'bhasker',
            'source_type' => NewsSource::TYPE_RSS,
            'feed_url' => 'https://example.com/bhasker-rss.xml',
            'active' => true,
        ]);

        ExternalHeadline::create([
            'news_source_id' => $source->id,
            'title' => 'उज्जैन महाकाल भस्म आरती दर्शन अपडेट',
            'source_url' => 'https://example.com/story-old',
            'guid' => 'old-guid-1',
            'published_at' => now()->subHour(),
            'fetched_at' => now()->subHour(),
        ]);

        $rssXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Bhasker</title>
    <item>
      <guid>brand-new-guid-2</guid>
      <title>उज्जैन महाकाल भस्म आरती दर्शन अपडेट</title>
      <link>https://example.com/story-updated</link>
      <pubDate>Sat, 05 Dec 2026 08:00:00 +0000</pubDate>
      <description><![CDATA[Updated copy]]></description>
    </item>
  </channel>
</rss>
XML;

        Http::fake([
            'https://example.com/bhasker-rss.xml' => Http::response($rssXml, 200, ['Content-Type' => 'application/xml']),
        ]);

        $this->artisan('app:fetch-headlines', ['--source' => $source->id])->assertSuccessful();

        $this->assertSame(
            1,
            ExternalHeadline::where('title', 'उज्जैन महाकाल भस्म आरती दर्शन अपडेट')->count()
        );
    }
}
