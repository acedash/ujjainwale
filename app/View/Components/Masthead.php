<?php

namespace App\View\Components;

use App\Models\Category;
use App\Services\WeatherService;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\Component;

class Masthead extends Component
{
    /**
     * Weather information for the navbar.
     *
     * @var array{temp: int, city: string, weather_code: int, is_day: int}
     */
    public array $weather;

    /**
     * Curated, unique categories for the News dropdown.
     *
     * @var Collection<int, Category>
     */
    public Collection $newsCategories;

    /**
     * Create a new component instance.
     */
    public function __construct(?WeatherService $weatherService = null)
    {
        $weatherService ??= app(WeatherService::class);
        $this->weather = $weatherService->getUjjainWeather();

        if (app()->runningUnitTests()) {
            $this->newsCategories = $this->resolveNewsCategories();

            return;
        }

        // Store plain arrays in cache because config('cache.serializable_classes') is false
        $cachedRows = Cache::remember('masthead_news_categories_v2', 600, function (): array {
            return $this->resolveNewsCategories()
                ->map(fn (Category $cat): array => $cat->only(['id', 'name', 'slug']))
                ->values()
                ->all();
        });

        $this->newsCategories = Category::hydrate(is_array($cachedRows) ? $cachedRows : [])->toBase();
    }

    /**
     * Resolve unique, high-priority Hindi news categories.
     *
     * @return Collection<int, Category>
     */
    protected function resolveNewsCategories(): Collection
    {
        $prioritySlugs = [
            'ujjain-news',
            'city-local',
            'crime-safety',
            'dharma-culture',
            'politics-governance',
            'business-market',
            'sports-news',
            'weather',
        ];

        // 1. Fetch priority categories
        $categories = Category::whereIn('slug', $prioritySlugs)
            ->get()
            ->unique('name')
            ->sortBy(function (Category $cat) use ($prioritySlugs): int {
                $idx = array_search($cat->slug, $prioritySlugs, true);

                return $idx === false ? 99 : $idx;
            });

        // 2. Fallback if fewer than 6 categories found
        if ($categories->count() < 6) {
            $existingNames = $categories->pluck('name')->all();

            $more = Category::whereIn('type', ['news', 'both'])
                ->whereNotIn('slug', ['makhapashhatha'])
                ->where('name', 'not like', '%/%')
                ->where('name', 'not like', '%>%')
                ->where('name', 'not like', '%MADHYA%')
                ->get()
                ->reject(fn (Category $c) => in_array($c->name, $existingNames, true))
                ->unique('name')
                ->take(6 - $categories->count());

            $categories = $categories->concat($more);
        }

        return $categories->values();
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.masthead', [
            'weather' => $this->weather,
            'newsCategories' => $this->newsCategories,
        ]);
    }
}
