<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use Illuminate\Http\Request;

class ArticleController extends Controller
{
    public function index(Request $request)
    {
        $query = Article::published()
            ->with(['media', 'author', 'categories'])
            ->latest('published_at');

        if ($request->filled('category')) {
            $query->whereHas('categories', function ($q) use ($request) {
                $q->where('slug', $request->query('category'));
            });
        }

        if ($request->filled('search')) {
            $searchTerm = $request->query('search');
            $query->where(function ($q) use ($searchTerm) {
                $q->where('title', 'like', '%'.$searchTerm.'%')
                    ->orWhere('body', 'like', '%'.$searchTerm.'%');
            });
        }

        $articles = $query->paginate(12)->withQueryString();
        $categories = Category::has('articles')->whereNotIn('slug', ['makhapashhatha'])->orderBy('name')->get();

        return view('articles.index', compact('articles', 'categories'));
    }

    public function show(Article $article)
    {
        $article->load(['categories', 'neighborhoods', 'author', 'mentionedBusinesses']);

        $categoryIds = $article->categories->pluck('id');

        $relatedArticles = Article::published()
            ->with(['media', 'categories', 'author'])
            ->where('id', '!=', $article->id)
            ->when($categoryIds->isNotEmpty(), function ($query) use ($categoryIds) {
                $query->whereHas('categories', fn ($q) => $q->whereIn('categories.id', $categoryIds));
            })
            ->latest('published_at')
            ->take(4)
            ->get();

        if ($relatedArticles->count() < 4) {
            $excludeIds = $relatedArticles->pluck('id')->push($article->id);
            $fallback = Article::published()
                ->with(['media', 'categories', 'author'])
                ->whereNotIn('id', $excludeIds)
                ->latest('published_at')
                ->take(4 - $relatedArticles->count())
                ->get();
            $relatedArticles = $relatedArticles->concat($fallback);
        }

        $categories = Category::has('articles')
            ->whereNotIn('slug', ['makhapashhatha'])
            ->orderBy('name')
            ->take(8)
            ->get();

        return view('articles.show', compact('article', 'relatedArticles', 'categories'));
    }
}
