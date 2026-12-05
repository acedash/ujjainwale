<?php

namespace App\Console\Commands;

use App\Http\Controllers\HomeController;
use App\Models\Category;
use App\Models\ExternalHeadline;
use App\Models\NewsSource;
use App\Services\FacebookService;
use App\Services\HeadlineCategorizerService;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use SimplePie\SimplePie;

class FetchExternalHeadlines extends Command
{
    protected $signature = 'app:fetch-headlines {--source= : Optional NewsSource ID to fetch only one source}';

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
        $sourceId = $this->option('source');
        $sources = NewsSource::where('active', true)
            ->when($sourceId, fn ($q) => $q->where('id', $sourceId))
            ->get();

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
        $this->repairPendingFacebookThumbnails();
        HomeController::forgetCaches();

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
            $cachedThumb = $this->cacheFacebookImageIfNeeded($post['thumbnail_url'] ?? null, (string) $post['guid']);

            if (! $headline) {
                $headline = ExternalHeadline::create([
                    'news_source_id' => $source->id,
                    'author_name' => $post['author_name'] ?? null,
                    'title' => $post['title'],
                    'original_snippet' => $post['original_snippet'],
                    'ai_summary' => null,
                    'source_url' => $post['source_url'],
                    'thumbnail_url' => $cachedThumb,
                    'guid' => $post['guid'],
                    'published_at' => $post['published_at'],
                    'fetched_at' => now(),
                ]);
                $added++;
            } else {
                $updates = [];
                if ($cachedThumb && $cachedThumb !== $headline->thumbnail_url) {
                    $updates['thumbnail_url'] = $cachedThumb;
                }
                if (empty($headline->author_name) && ! empty($post['author_name'])) {
                    $updates['author_name'] = $post['author_name'];
                }
                if ($updates !== []) {
                    $headline->update($updates);
                }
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
        $feed->enable_cache(false);

        if (str_starts_with($source->feed_url, 'http')) {
            $response = Http::timeout(20)
                ->withHeaders(['User-Agent' => 'Ujjain734Bot/1.0 (+https://ujjain734.com)'])
                ->get($source->feed_url);

            if (! $response->successful()) {
                return 0;
            }

            $feed->set_raw_data($response->body());
        } else {
            $feed->set_feed_url($source->feed_url);
        }

        $feed->init();

        $added = 0;

        foreach ($feed->get_items() as $item) {
            $guid = $item->get_id();
            if (empty($guid)) {
                $guid = hash('sha256', $item->get_permalink() ?? $item->get_title());
            } elseif (strlen($guid) > 250) {
                $guid = hash('sha256', $guid);
            }

            $title = trim((string) $item->get_title());
            $permalink = $item->get_permalink();

            $headline = ExternalHeadline::where('guid', $guid)
                ->when($permalink, fn ($q) => $q->orWhere('source_url', $permalink))
                ->when($title !== '', fn ($q) => $q->orWhere(fn ($sq) => $sq->where('news_source_id', $source->id)->where('title', $title)))
                ->first();

            $rawContent = (string) ($item->get_content() ?: $item->get_description() ?: '');
            $thumbnail = null;
            if (preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', $rawContent, $imgMatch)) {
                $thumbnail = $this->decodeUrlEntities($imgMatch[1]);
            }
            if (! $thumbnail && ($enclosure = $item->get_enclosure())) {
                $enclosureUrl = $enclosure->get_link() ?: $enclosure->get_thumbnail();
                $thumbnail = $enclosureUrl ? $this->decodeUrlEntities($enclosureUrl) : null;
            }

            $authorName = trim((string) ($item->get_author()?->get_name() ?? ''));
            if ($authorName === '') {
                $creatorTags = $item->get_item_tags('http://purl.org/dc/elements/1.1/', 'creator');
                $authorName = trim((string) ($creatorTags[0]['data'] ?? ''));
            }
            $authorName = $authorName !== '' ? html_entity_decode($authorName, ENT_QUOTES | ENT_HTML5, 'UTF-8') : null;

            $cachedThumb = $this->cacheFacebookImageIfNeeded($thumbnail ?: $headline?->thumbnail_url, $guid);

            if (! $headline) {
                if ($title === '') {
                    continue;
                }

                $snippet = trim(html_entity_decode(strip_tags($rawContent), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

                $headline = ExternalHeadline::create([
                    'news_source_id' => $source->id,
                    'author_name' => $authorName,
                    'title' => $title,
                    'original_snippet' => $snippet,
                    'ai_summary' => null,
                    'source_url' => $permalink,
                    'thumbnail_url' => $cachedThumb,
                    'guid' => $guid,
                    'published_at' => $item->get_date('Y-m-d H:i:s'),
                    'fetched_at' => now(),
                ]);
                $added++;
            } else {
                $updates = [];
                if ($cachedThumb && $cachedThumb !== $headline->thumbnail_url) {
                    $updates['thumbnail_url'] = $cachedThumb;
                }
                if (empty($headline->author_name) && $authorName) {
                    $updates['author_name'] = $authorName;
                }
                if ($updates !== []) {
                    $headline->update($updates);
                }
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

    /**
     * Repeatedly decode HTML entities in URLs (e.g. "&amp;amp;" -> "&") before fetching.
     */
    protected function decodeUrlEntities(string $url): string
    {
        $url = trim($url);

        do {
            $previous = $url;
            $url = html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        } while ($url !== $previous);

        return $url;
    }

    /**
     * Backfill any older uncached Facebook CDN thumbnails already saved in the database.
     */
    protected function repairPendingFacebookThumbnails(): void
    {
        $pending = ExternalHeadline::query()
            ->where(function ($q): void {
                $q->where('thumbnail_url', 'like', '%fbcdn.net%')
                    ->orWhere('thumbnail_url', 'like', '%fbsbx.com%');
            })
            ->latest('published_at')
            ->take(25)
            ->get();

        foreach ($pending as $headline) {
            $cached = $this->cacheFacebookImageIfNeeded($headline->thumbnail_url, (string) $headline->guid);
            if ($cached && $cached !== $headline->thumbnail_url) {
                $headline->update(['thumbnail_url' => $cached]);
            }
        }
    }

    /**
     * Download and locally cache Facebook CDN thumbnails so browser CORP headers never block them.
     */
    protected function cacheFacebookImageIfNeeded(?string $url, string $guid): ?string
    {
        if (empty($url) || str_starts_with($url, '/storage/')) {
            return $url;
        }

        $url = $this->decodeUrlEntities($url);

        $host = (string) parse_url($url, PHP_URL_HOST);
        if (! preg_match('/(fbcdn\.net|fbsbx\.com|facebook\.com)$/i', $host)) {
            return $url;
        }

        $baseHash = sha1($guid !== '' ? $guid : $url);

        foreach (['jpg', 'png', 'webp'] as $ext) {
            $existingPath = "headlines/{$baseHash}.{$ext}";
            if (Storage::disk('public')->exists($existingPath)) {
                return '/storage/app/public/'.$existingPath;
            }
        }

        try {
            $response = Http::timeout(15)
                ->withHeaders(['User-Agent' => 'Ujjain734Bot/1.0 (+https://ujjain734.com)'])
                ->get($url);

            if (! $response->successful()) {
                return $url;
            }

            $contentType = strtolower((string) $response->header('Content-Type'));
            if (! str_starts_with($contentType, 'image/')) {
                return $url;
            }

            $ext = match (true) {
                str_contains($contentType, 'png') => 'png',
                str_contains($contentType, 'webp') => 'webp',
                default => 'jpg',
            };

            $storagePath = "headlines/{$baseHash}.{$ext}";
            Storage::disk('public')->put($storagePath, $response->body());

            return '/storage/app/public/'.$storagePath;
        } catch (Exception $e) {
            Log::warning("Failed caching Facebook thumbnail {$url}: ".$e->getMessage());

            return $url;
        }
    }
}
