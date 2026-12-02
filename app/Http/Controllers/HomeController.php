<?php

namespace App\Http\Controllers;

use App\Models\Advertisement;
use App\Models\Article;
use App\Models\Business;
use App\Models\Category;
use App\Models\ExternalHeadline;
use App\Models\Neighborhood;

class HomeController extends Controller
{
    public function index()
    {
        // 1. Hero Carousel Items (Chronologically latest news & recent editorial stories)
        $recentExternal = ExternalHeadline::with(['categories', 'newsSource'])
            ->latest('published_at')
            ->take(6)
            ->get();

        $recentArticles = Article::published()
            ->with(['categories', 'author', 'media'])
            ->latest('published_at')
            ->take(6)
            ->get();

        $heroItems = $recentExternal->concat($recentArticles)
            ->sortByDesc(function ($item): int {
                $timestamp = ($item->published_at ?? $item->created_at)?->timestamp ?? 0;

                // Prioritize explicitly featured items published within the last 14 days
                if ($item->is_featured && ($item->published_at ?? $item->created_at)?->gt(now()->subDays(14))) {
                    $timestamp += 86400;
                }

                return $timestamp;
            })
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

        $usedArticleIds = array_merge($usedArticleIds, $breakingNews->whereInstanceOf(Article::class)->pluck('id')->toArray());
        $usedExternalIds = array_merge($usedExternalIds, $breakingNews->whereInstanceOf(ExternalHeadline::class)->pluck('id')->toArray());

        // 3. Category 1, Category 2, Category 3 (Curated top editorial & local categories)
        $categories = Category::whereIn('type', ['news', 'both'])
            ->whereNotIn('slug', [
                'makhapashhatha',
                'vashashhasahatayahatha-lghakathae',
                'business',
                'civic',
                'sports',
                'food',
            ])
            ->with([
                'articles' => function ($query) use ($usedArticleIds) {
                    $query->published()
                        ->whereNotIn('articles.id', $usedArticleIds)
                        ->latest('published_at')
                        ->limit(6)
                        ->with(['categories', 'author']);
                },
                'externalHeadlines' => function ($query) use ($usedExternalIds) {
                    $query->whereNotIn('external_headlines.id', $usedExternalIds)
                        ->latest('published_at')
                        ->limit(6)
                        ->with(['categories', 'newsSource']);
                },
            ])
            ->get();

        foreach ($categories as $cat) {
            $cat->feedItems = $cat->articles->concat($cat->externalHeadlines)
                ->sortByDesc(fn ($item) => $item->published_at ?? $item->created_at)
                ->take(4)
                ->values();
        }

        $activeCategories = $categories
            ->filter(fn ($cat) => $cat->feedItems->count() >= 2)
            ->sortByDesc(fn ($cat) => $cat->feedItems->count())
            ->values();

        $category1 = $activeCategories->get(0);
        $category2 = $activeCategories->get(1);
        $category3 = $activeCategories->get(2);

        // 4. Yellow Pages / Local Businesses Showcase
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

        // 7. Editorial Stories Showcase (Ujjain Journal & Stories)
        $stories = Article::published()
            ->with(['categories', 'author', 'media'])
            ->whereNotIn('id', $usedArticleIds)
            ->latest('published_at')
            ->take(4)
            ->get();

        if ($stories->count() < 4) {
            $fallbackStories = Article::published()
                ->with(['categories', 'author', 'media'])
                ->whereNotIn('id', $stories->pluck('id'))
                ->latest('published_at')
                ->take(4 - $stories->count())
                ->get();
            $stories = $stories->concat($fallbackStories)->values();
        }

        return view('welcome', compact(
            'heroItems',
            'breakingNews',
            'stories',
            'category1',
            'category2',
            'category3',
            'featuredBusinesses',
            'neighborhoods',
            'latestHeadlines',
            'advertisements'
        ));
    }
}
