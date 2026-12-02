<?php

namespace App\Http\Controllers;

use App\Models\Advertisement;
use App\Models\Article;
use App\Models\Business;
use App\Models\ExternalHeadline;
use App\Models\Neighborhood;

class HomeController extends Controller
{
    public function index()
    {
        // 1. Hero Carousel Items (Latest 4 live news + latest 2 /blog stories, sorted newest-first)
        $latestExternal = ExternalHeadline::with(['categories', 'newsSource'])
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
                ->whereNotIn('id', $latestExternal->pluck('id'))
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
        $usedExternalIds = $heroItems->whereInstanceOf(ExternalHeadline::class)->pluck('id')->toArray();

        // 2. Breaking News (Latest live news sources + recent editorial articles sorted strictly by recency)
        $breakingExternal = ExternalHeadline::with(['categories', 'newsSource'])
            ->whereNotIn('id', $usedExternalIds)
            ->latest('published_at')
            ->take(6)
            ->get();

        $breakingArticles = Article::published()
            ->with(['categories', 'author', 'media'])
            ->whereNotIn('id', $usedArticleIds)
            ->latest('published_at')
            ->take(3)
            ->get();

        $breakingNews = $breakingExternal->concat($breakingArticles)
            ->sortByDesc(fn ($item) => $item->published_at ?? $item->created_at)
            ->take(6)
            ->values();

        // 3. Yellow Pages / Local Businesses Showcase
        $featuredBusinesses = Business::with(['categories', 'neighborhoods', 'media'])
            ->withCount(['reviews' => fn ($q) => $q->where('is_approved', true)])
            ->withAvg(['reviews' => fn ($q) => $q->where('is_approved', true)], 'rating')
            ->whereNotIn('status', ['pending_review', 'rejected'])
            ->latest('is_featured')
            ->latest()
            ->take(4)
            ->get();

        // 5. Top ticker, neighborhoods & latest external headlines (Prioritize Ujjain News)
        $neighborhoods = Neighborhood::orderBy('name')->get();
        $latestHeadlines = ExternalHeadline::with(['categories', 'newsSource'])
            ->whereHas('categories', fn ($q) => $q->where('slug', 'ujjain-news'))
            ->latest('published_at')
            ->take(6)
            ->get();

        if ($latestHeadlines->count() < 6) {
            $fallbackHeadlines = ExternalHeadline::with(['categories', 'newsSource'])
                ->whereNotIn('id', $latestHeadlines->pluck('id'))
                ->latest('published_at')
                ->take(6 - $latestHeadlines->count())
                ->get();
            $latestHeadlines = $latestHeadlines->concat($fallbackHeadlines)->take(6)->values();
        }

        // 6. Admin-managed advertisements
        $advertisements = Advertisement::with('media')
            ->active()
            ->orderBy('order')
            ->get()
            ->groupBy('placement');

        // 7. Editorial Stories Showcase (Latest 4 published /blog stories)
        $stories = Article::published()
            ->with(['categories', 'author', 'media'])
            ->latest('published_at')
            ->take(4)
            ->get();

        return view('welcome', compact(
            'heroItems',
            'breakingNews',
            'stories',
            'featuredBusinesses',
            'neighborhoods',
            'latestHeadlines',
            'advertisements'
        ));
    }
}
