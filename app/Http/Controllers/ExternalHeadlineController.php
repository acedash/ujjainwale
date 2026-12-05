<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\ExternalHeadline;
use Illuminate\Http\Request;

class ExternalHeadlineController extends Controller
{
    public function index(Request $request)
    {
        $query = ExternalHeadline::with(['newsSource', 'categories'])
            ->latest('published_at');

        if ($request->filled('category')) {
            $query->whereHas('categories', function ($q) use ($request) {
                $q->where('slug', $request->query('category'));
            });
        }

        if ($request->query('source') === 'facebook') {
            $query->fromFacebook();
        }

        $headlines = $query->paginate(21)->withQueryString();

        $categories = Category::has('externalHeadlines')
            ->whereIn('type', ['news', 'both'])
            ->whereNotIn('slug', ['makhapashhatha'])
            ->orderByRaw("slug = 'ujjain-news' DESC, name ASC")
            ->get()
            ->unique('name')
            ->values();

        return view('external.index', compact('headlines', 'categories'));
    }

    public function show(ExternalHeadline $headline)
    {
        $headline->load(['newsSource', 'categories']);

        $categoryIds = $headline->categories->pluck('id');

        $relatedHeadlines = ExternalHeadline::with(['newsSource', 'categories'])
            ->where('id', '!=', $headline->id)
            ->when($categoryIds->isNotEmpty(), function ($query) use ($categoryIds) {
                $query->whereHas('categories', fn ($q) => $q->whereIn('categories.id', $categoryIds));
            })
            ->latest('published_at')
            ->take(5)
            ->get();

        if ($relatedHeadlines->count() < 5) {
            $excludeIds = $relatedHeadlines->pluck('id')->push($headline->id);
            $fallback = ExternalHeadline::with(['newsSource', 'categories'])
                ->whereNotIn('id', $excludeIds)
                ->latest('published_at')
                ->take(5 - $relatedHeadlines->count())
                ->get();
            $relatedHeadlines = $relatedHeadlines->concat($fallback);
        }

        $categories = Category::has('externalHeadlines')
            ->whereIn('type', ['news', 'both'])
            ->whereNotIn('slug', ['makhapashhatha'])
            ->orderByRaw("slug = 'ujjain-news' DESC, name ASC")
            ->take(8)
            ->get();

        return view('external.show', compact('headline', 'relatedHeadlines', 'categories'));
    }
}
