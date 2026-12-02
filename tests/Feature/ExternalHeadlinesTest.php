<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\ExternalHeadline;
use App\Models\NewsSource;
use App\Services\HeadlineCategorizerService;
use App\Services\HeadlineSummarizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            'original_snippet' => 'पहला वाक्य उज्जैन के बारे में है। दूसरा वाक्य यातायात नियमों से जुड़ा है। तीसरा वाक्य पुलिस प्रशासन के बारे में है। चौथा वाक्य नागरिकों की सुविधा के लिए है। पांचवां वाक्य प्रमुख चौराहों के बारे में है।',
            'source_url' => 'https://example.com/bhasker-report',
            'guid' => 'test-guid-show-1',
            'published_at' => now(),
            'fetched_at' => now(),
        ]);

        $response = $this->get(route('external.show', $headline));

        $response->assertStatus(200);
        $response->assertSee('उज्जैन में नई ट्रैफिक व्यवस्था शुरू');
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
}
