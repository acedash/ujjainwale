<?php

namespace App\Http\Controllers;

use App\Models\Advertisement;
use App\Models\Article;
use App\Models\Business;
use App\Models\ExternalHeadline;
use App\Models\Neighborhood;
use App\Models\NewsSource;

class HomeController extends Controller
{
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

        // 1. Hero Carousel Items (Latest 4 live news + latest 2 /blog stories, sorted newest-first)
        $latestExternal = ExternalHeadline::with(['categories', 'newsSource'])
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

        // 2. Breaking News (Strictly Ujjain-related news, never duplicating Hero items)
        $breakingNews = ExternalHeadline::with(['categories', 'newsSource'])
            ->ujjainRelated()
            ->whereNotIn('id', $usedExternalIds)
            ->latest('published_at')
            ->take(6)
            ->get();

        $usedExternalIds = array_merge($usedExternalIds, $breakingNews->pluck('id')->toArray());

        // 3. Yellow Pages / Local Businesses Showcase
        $featuredBusinesses = Business::with(['categories', 'neighborhoods', 'media'])
            ->withCount(['reviews' => fn ($q) => $q->where('is_approved', true)])
            ->withAvg(['reviews' => fn ($q) => $q->where('is_approved', true)], 'rating')
            ->whereNotIn('status', ['pending_review', 'rejected'])
            ->latest('is_featured')
            ->latest()
            ->take(4)
            ->get();

        // 4. Neighborhoods & Latest Ujjain Headlines (Strictly Ujjain-related news, never duplicating Hero or Breaking News)
        $neighborhoods = Neighborhood::orderBy('name')->get();
        $latestHeadlines = ExternalHeadline::with(['categories', 'newsSource'])
            ->ujjainRelated()
            ->whereNotIn('id', $usedExternalIds)
            ->latest('published_at')
            ->take(6)
            ->get();

        $usedExternalIds = array_merge($usedExternalIds, $latestHeadlines->pluck('id')->toArray());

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
