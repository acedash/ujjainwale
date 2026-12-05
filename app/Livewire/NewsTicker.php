<?php

namespace App\Livewire;

use App\Models\Article;
use App\Models\ExternalHeadline;
use Livewire\Component;

class NewsTicker extends Component
{
    public function render()
    {
        $articles = Article::query()
            ->select(['id', 'title', 'slug', 'published_at', 'created_at'])
            ->with('categories:id,name,slug')
            ->published()
            ->latest('published_at')
            ->take(10)
            ->get();

        $externalHeadlines = ExternalHeadline::query()
            ->select(['id', 'news_source_id', 'title', 'published_at', 'fetched_at'])
            ->with('categories:id,name,slug')
            ->latest('published_at')
            ->take(10)
            ->get();

        $headlines = $articles->concat($externalHeadlines)
            ->sortByDesc(function ($item) {
                return $item->published_at ?? $item->created_at;
            })
            ->unique(fn ($item): string => ExternalHeadline::dedupeKey($item->title))
            ->take(10)
            ->values();

        return view('livewire.news-ticker', [
            'headlines' => $headlines,
        ]);
    }
}
