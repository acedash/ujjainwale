<?php

namespace App\Http\Controllers;

use App\Models\Advertisement;
use App\Models\Article;
use App\Models\Business;
use App\Models\ExternalHeadline;
use App\Models\Neighborhood;
use App\Models\NewsSource;
use Illuminate\Support\Facades\Cache;

class HomeController extends Controller
{
    public static function forgetCaches(): void
    {
        Cache::forget('home_ujjain_ids_v3');
        Cache::forget('home_neighborhoods_v2');
        Cache::forget('masthead_news_categories_v2');
    }

    public function index()
    {
        $seenTitleKeys = [];
        $takeUnique = function ($items, int $limit) use (&$seenTitleKeys) {
            $selected = collect();

            foreach ($items as $item) {
                if ($selected->count() >= $limit) {
                    break;
                }

                $key = ExternalHeadline::dedupeKey($item->title ?? '');
                if ($key !== '' && isset($seenTitleKeys[$key])) {
                    continue;
                }

                if ($key !== '') {
                    $seenTitleKeys[$key] = true;
                }

                $selected->push($item);
            }

            return $selected->values();
        };

        // 0. Reserve latest Ujjainwale FB / Facebook posts exclusively for the Ujjainwale FB section
        $ujjainwaleFbSource = NewsSource::facebookSources()
            ->where('active', true)
            ->orderByRaw("CASE WHEN name LIKE '%Ujjainwale%' THEN 0 ELSE 1 END, id ASC")
            ->first();

        $ujjainwaleFbHeadlines = $takeUnique(
            ExternalHeadline::with(['categories', 'newsSource'])
                ->fromFacebook()
                ->latest('published_at')
                ->take(18)
                ->get(),
            6
        );

        $usedExternalIds = $ujjainwaleFbHeadlines->pluck('id')->toArray();

        // 1. Hero Carousel Items (Latest 4 non-Facebook live news + latest 2 /blog stories, sorted newest-first)
        $latestExternal = $takeUnique(
            ExternalHeadline::with(['categories', 'newsSource'])
                ->excludingFacebook()
                ->whereNotIn('id', $usedExternalIds)
                ->latest('published_at')
                ->take(16)
                ->get(),
            4
        );

        $latestBlog = Article::published()
            ->with(['categories', 'author', 'media'])
            ->latest('published_at')
            ->take(2)
            ->get();

        $heroPool = $latestExternal->concat($latestBlog);

        if ($heroPool->count() < 6) {
            $moreExternal = $takeUnique(
                ExternalHeadline::with(['categories', 'newsSource'])
                    ->excludingFacebook()
                    ->whereNotIn('id', array_merge($usedExternalIds, $latestExternal->pluck('id')->toArray()))
                    ->latest('published_at')
                    ->take(18)
                    ->get(),
                6 - $heroPool->count()
            );
            $heroPool = $heroPool->concat($moreExternal);
        }

        if ($heroPool->count() < 6) {
            $moreBlog = Article::published()
                ->with(['categories', 'author', 'media'])
                ->whereNotIn('id', $latestBlog->pluck('id'))
                ->latest('published_at')
                ->take(6 - $heroPool->count())
                ->get();
            $heroPool = $heroPool->concat($moreBlog);
        }

        $heroItems = $heroPool
            ->sortByDesc(fn ($item): int => ($item->published_at ?? $item->created_at)?->timestamp ?? 0)
            ->take(6)
            ->values();

        $usedArticleIds = $heroItems->whereInstanceOf(Article::class)->pluck('id')->toArray();
        $usedExternalIds = array_values(array_unique(array_merge(
            $usedExternalIds,
            $heroItems->whereInstanceOf(ExternalHeadline::class)->pluck('id')->toArray()
        )));

        // 2 & 4. Combined Ujjain-related non-Facebook news lookup (12 unique items split into Breaking News + Latest Ujjain Headlines)
        $resolveUjjainIds = fn () => ExternalHeadline::query()
            ->excludingFacebook()
            ->ujjainRelated()
            ->whereNotIn('id', $usedExternalIds)
            ->latest('published_at')
            ->take(36)
            ->get(['id', 'title'])
            ->all();

        $latestHeadlineId = app()->runningUnitTests() ? 0 : (int) (ExternalHeadline::max('id') ?? 0);
        $ujjainRows = app()->runningUnitTests()
            ? $resolveUjjainIds()
            : Cache::remember('home_ujjain_ids_v3:'.$latestHeadlineId.':'.md5(implode(',', $usedExternalIds)), 180, function () use ($resolveUjjainIds): array {
                return collect($resolveUjjainIds())
                    ->map(fn ($row): array => ['id' => $row->id, 'title' => $row->title])
                    ->all();
            });

        $uniqueUjjainIds = [];
        foreach ($ujjainRows as $row) {
            $rowId = is_array($row) ? $row['id'] : $row->id;
            $rowTitle = is_array($row) ? $row['title'] : $row->title;
            $key = ExternalHeadline::dedupeKey($rowTitle);

            if ($key !== '' && isset($seenTitleKeys[$key])) {
                continue;
            }

            if ($key !== '') {
                $seenTitleKeys[$key] = true;
            }

            $uniqueUjjainIds[] = $rowId;
            if (count($uniqueUjjainIds) >= 12) {
                break;
            }
        }

        $ujjainPool = collect();
        if ($uniqueUjjainIds !== []) {
            $orderMap = array_flip($uniqueUjjainIds);
            $ujjainPool = ExternalHeadline::with(['categories', 'newsSource'])
                ->whereIn('id', $uniqueUjjainIds)
                ->get()
                ->sortBy(fn (ExternalHeadline $item): int => $orderMap[$item->id] ?? 999)
                ->values();
        }

        $breakingNews = $ujjainPool->slice(0, 6)->values();
        $latestHeadlines = $ujjainPool->slice(6, 6)->values();

        $usedExternalIds = array_merge($usedExternalIds, $ujjainPool->pluck('id')->toArray());

        // 3. Yellow Pages / Local Businesses Showcase
        $featuredBusinesses = Business::with(['categories', 'neighborhoods', 'media'])
            ->withCount(['reviews' => fn ($q) => $q->where('is_approved', true)])
            ->withAvg(['reviews' => fn ($q) => $q->where('is_approved', true)], 'rating')
            ->whereNotIn('status', ['pending_review', 'rejected'])
            ->latest('is_featured')
            ->latest()
            ->take(4)
            ->get();

        // 4b. Neighborhoods (stored as plain scalar arrays because serializable_classes is false)
        if (app()->runningUnitTests()) {
            $neighborhoods = Neighborhood::orderBy('name')->get();
        } else {
            $cachedHoods = Cache::remember('home_neighborhoods_v2', 600, function (): array {
                return Neighborhood::orderBy('name')
                    ->get(['id', 'name', 'slug'])
                    ->map(fn (Neighborhood $hood): array => $hood->only(['id', 'name', 'slug']))
                    ->values()
                    ->all();
            });
            $neighborhoods = Neighborhood::hydrate(is_array($cachedHoods) ? $cachedHoods : []);
        }

        // 5. Admin-managed advertisements
        $advertisements = Advertisement::with('media')
            ->active()
            ->orderBy('order')
            ->get()
            ->groupBy('placement');

        // 6. Editorial Stories Showcase (Latest published /blog stories, avoiding duplicates from Hero)
        $stories = Article::published()
            ->with(['categories', 'author', 'media'])
            ->whereNotIn('id', $usedArticleIds)
            ->latest('published_at')
            ->take(4)
            ->get();

        if ($stories->isEmpty()) {
            $stories = Article::published()
                ->with(['categories', 'author', 'media'])
                ->latest('published_at')
                ->take(4)
                ->get();
        }

        return view('welcome', compact(
            'heroItems',
            'breakingNews',
            'stories',
            'featuredBusinesses',
            'neighborhoods',
            'latestHeadlines',
            'ujjainwaleFbHeadlines',
            'ujjainwaleFbSource',
            'advertisements'
        ));
    }
}
