<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\ExternalHeadline;
use App\Models\NewsSource;
use App\Services\FacebookService;
use App\Services\HeadlineCategorizerService;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use SimplePie\SimplePie;

class FetchExternalHeadlines extends Command
{
    protected $signature = 'app:fetch-headlines';

    /**
     * The console command aliases.
     *
     * @var array<int, string>
     */
    protected $aliases = ['app:fetch-external-headlines'];

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fetch external headlines from active RSS feeds and Facebook Pages';

    /**
     * Execute the console command.
     */
    public function handle(FacebookService $facebookService, HeadlineCategorizerService $categorizer): int
    {
        $sources = NewsSource::where('active', true)->get();

        $this->info("Found {$sources->count()} active sources.");
        $newCount = 0;

        foreach ($sources as $source) {
            $this->info("Fetching: {$source->name}");

            try {
                if ($source->source_type === NewsSource::TYPE_FACEBOOK_PAGE) {
                    $newCount += $this->fetchFromFacebookPage($source, $facebookService, $categorizer);
                } else {
                    $newCount += $this->fetchFromRss($source, $categorizer);
                }
            } catch (Exception $e) {
                $this->error("Error fetching {$source->name}: ".$e->getMessage());
                Log::error("FetchExternalHeadlines error for {$source->name}: ".$e->getMessage());
            }
        }

        $this->info("Fetch complete. Added {$newCount} new headlines.");

        return self::SUCCESS;
    }

    /**
     * Fetch posts from a configured Facebook Page NewsSource.
     */
    protected function fetchFromFacebookPage(
        NewsSource $source,
        FacebookService $facebookService,
        HeadlineCategorizerService $categorizer
    ): int {
        if (empty($source->facebook_page_id)) {
            $this->warn("Skipping {$source->name}: missing Facebook Page ID.");

            return 0;
        }

        $posts = $facebookService->fetchPagePosts(
            (string) $source->facebook_page_id,
            $source->facebook_page_token ?: null
        );

        $added = 0;

        foreach ($posts as $post) {
            $headline = ExternalHeadline::where('guid', $post['guid'])->first();

            if (! $headline) {
                $headline = ExternalHeadline::create([
                    'news_source_id' => $source->id,
                    'title' => $post['title'],
                    'original_snippet' => $post['original_snippet'],
                    'ai_summary' => null,
                    'source_url' => $post['source_url'],
                    'thumbnail_url' => $post['thumbnail_url'],
                    'guid' => $post['guid'],
                    'published_at' => $post['published_at'],
                    'fetched_at' => now(),
                ]);
                $added++;
            }

            if ($source->default_category_id) {
                $headline->categories()->syncWithoutDetaching([$source->default_category_id]);
            }

            $categorizer->categorize($headline);
        }

        return $added;
    }

    /**
     * Fetch items from a standard RSS / Atom / RSS-Bridge feed.
     */
    protected function fetchFromRss(NewsSource $source, HeadlineCategorizerService $categorizer): int
    {
        if (empty($source->feed_url)) {
            return 0;
        }

        $feed = new SimplePie;
        $feed->set_feed_url($source->feed_url);
        $feed->enable_cache(false);
        $feed->init();

        $added = 0;

        foreach ($feed->get_items() as $item) {
            $guid = $item->get_id();
            if (empty($guid)) {
                $guid = hash('sha256', $item->get_permalink() ?? $item->get_title());
            } elseif (strlen($guid) > 250) {
                $guid = hash('sha256', $guid);
            }

            $headline = ExternalHeadline::where('guid', $guid)->first();

            if (! $headline) {
                $title = $item->get_title();
                if (empty($title)) {
                    continue;
                }

                $snippet = strip_tags($item->get_description() ?? '');

                $thumbnail = null;
                if ($enclosure = $item->get_enclosure()) {
                    $thumbnail = $enclosure->get_link();
                }

                $headline = ExternalHeadline::create([
                    'news_source_id' => $source->id,
                    'title' => $title,
                    'original_snippet' => $snippet,
                    'ai_summary' => null,
                    'source_url' => $item->get_permalink(),
                    'thumbnail_url' => $thumbnail,
                    'guid' => $guid,
                    'published_at' => $item->get_date('Y-m-d H:i:s'),
                    'fetched_at' => now(),
                ]);
                $added++;
            }

            if ($source->default_category_id) {
                $headline->categories()->syncWithoutDetaching([$source->default_category_id]);
            }

            if ($categories = $item->get_categories()) {
                foreach ($categories as $rssCategory) {
                    $term = trim($rssCategory->get_label() ?? $rssCategory->get_term());
                    if (! empty($term) && ! str_contains($term, '/') && ! str_contains($term, '>') && ! preg_match('/^[A-Z0-9_-]+$/', $term)) {
                        $category = Category::firstOrCreate(
                            ['name' => $term],
                            [
                                'slug' => Str::slug($term),
                                'type' => 'news',
                            ]
                        );
                        $headline->categories()->syncWithoutDetaching([$category->id]);
                    }
                }
            }

            $categorizer->categorize($headline);
        }

        return $added;
    }
}
