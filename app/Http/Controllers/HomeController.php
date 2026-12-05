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
        Cache::forget('home_ujjain_ids_v1');
        Cache::forget('home_neighborhoods_v2');
        Cache::forget('masthead_news_categories_v2');
    }

    public function index()
    {
        // 0. Reserve latest Ujjainwale FB / Facebook posts exclusively for the Ujjainwale FB section
        $ujjainwaleFbSource = NewsSource::facebookSources()
            ->where('active', true)
            ->orderByRaw("CASE WHEN name LIKE '%Ujjainwale%' THEN 0 ELSE 1 END, id ASC")
            ->first();

        $ujjainwaleFbHeadlines = ExternalHeadline::with(['categories', 'newsSource'])
            ->fromFacebook()
            ->latest('published_at')
            ->take(6)
            ->get();

        $usedExternalIds = $ujjainwaleFbHeadlines->pluck('id')->toArray();

        // 1. Hero Carousel Items (Latest 4 non-Facebook live news + latest 2 /blog stories, sorted newest-first)
        $latestExternal = ExternalHeadline::with(['categories', 'newsSource'])
            ->excludingFacebook()
            ->whereNotIn('id', $usedExternalIds)
            ->latest('published_at')
            ->take(4)
            ->get();

        $latestBlog = Article::published()
            ->with(['categories', 'author', 'media'])
            ->latest('published_at')
            ->take(2)
            ->get();

        $heroPool = $latestExternal->concat($latestBlog);

        if ($heroPool->count() < 6) {
            $moreExternal = ExternalHeadline::with(['categories', 'newsSource'])
                ->excludingFacebook()
                ->whereNotIn('id', array_merge($usedExternalIds, $latestExternal->pluck('id')->toArray()))
                ->latest('published_at')
                ->take(6 - $heroPool->count())
                ->get();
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

        // 2 & 4. Combined Ujjain-related non-Facebook news lookup (12 items split cleanly into Breaking News + Latest Ujjain Headlines)
        $resolveUjjainIds = fn () => ExternalHeadline::query()
            ->excludingFacebook()
            ->ujjainRelated()
            ->whereNotIn('id', $usedExternalIds)
            ->latest('published_at')
            ->take(12)
            ->pluck('id')
            ->all();

        $latestHeadlineId = app()->runningUnitTests() ? 0 : (int) (ExternalHeadline::max('id') ?? 0);
        $ujjainIds = app()->runningUnitTests()
            ? $resolveUjjainIds()
            : Cache::remember('home_ujjain_ids_v2:'.$latestHeadlineId.':'.md5(implode(',', $usedExternalIds)), 180, $resolveUjjainIds);

        $ujjainPool = collect();
        if ($ujjainIds !== []) {
            $orderMap = array_flip($ujjainIds);
            $ujjainPool = ExternalHeadline::with(['categories', 'newsSource'])
                ->whereIn('id', $ujjainIds)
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
