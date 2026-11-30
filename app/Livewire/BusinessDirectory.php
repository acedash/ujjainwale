<?php

namespace App\Livewire;

use App\Models\Business;
use App\Models\Category;
use App\Models\Neighborhood;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class BusinessDirectory extends Component
{
    use WithPagination;

    public string $search = '';

    public string $category = '';

    public string $neighborhood = '';

    public bool $showMapOnMobile = false;

    // Use query string to keep URL in sync
    protected $queryString = ['search', 'category', 'neighborhood'];

    public function updating($name, $value): void
    {
        if (in_array($name, ['search', 'category', 'neighborhood'])) {
            $this->resetPage();
        }
    }

    public function setCategory(string $id): void
    {
        $this->category = ($this->category === (string) $id) ? '' : (string) $id;
        $this->resetPage();
    }

    public function setNeighborhood(string $id): void
    {
        $this->neighborhood = ($this->neighborhood === (string) $id) ? '' : (string) $id;
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'category', 'neighborhood']);
        $this->resetPage();
    }

    public function toggleMobileMap(): void
    {
        $this->showMapOnMobile = ! $this->showMapOnMobile;
    }

    public function render(): View
    {
        $query = Business::with(['categories', 'neighborhoods'])
            ->withCount(['reviews' => fn ($q) => $q->where('is_approved', true)])
            ->withAvg(['reviews' => fn ($q) => $q->where('is_approved', true)], 'rating')
            ->whereNotNull('lat')
            ->whereNotNull('lng')
            ->where('status', '!=', 'pending_review');

        if (! empty($this->search)) {
            $term = '%'.$this->search.'%';
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhere('address', 'like', $term);
            });
        }

        if (! empty($this->category)) {
            $query->whereHas('categories', function ($q) {
                $q->where('categories.id', $this->category);
            });
        }

        if (! empty($this->neighborhood)) {
            $query->whereHas('neighborhoods', function ($q) {
                $q->where('neighborhoods.id', $this->neighborhood);
            });
        }

        $businesses = $query->latest('is_featured')->latest('id')->paginate(20);

        // Prepare map data (all matching results up to a reasonable limit, e.g., 200, for map markers)
        // We don't paginate map markers to ensure users see all relevant points on the map.
        $mapQuery = clone $query;
        $mapBusinesses = $mapQuery->limit(200)->get(['id', 'name', 'address', 'lat', 'lng', 'slug'])->map(function ($b) {
            return [
                'id' => $b->id,
                'name' => $b->name,
                'address' => $b->address,
                'lat' => $b->lat,
                'lng' => $b->lng,
                'url' => route('directory.show', $b->slug),
            ];
        });

        // Emit event to update map markers
        $this->dispatch('update-markers', markers: $mapBusinesses);

        return view('livewire.business-directory', [
            'businesses' => $businesses,
            'mapBusinesses' => $mapBusinesses,
            'categories' => Category::whereIn('type', ['business', 'both'])->orderBy('name')->get(),
            'neighborhoods' => Neighborhood::orderBy('name')->get(),
        ])->layout('layouts.app', [
            'title' => 'Business Directory & Map | Ujjain734',
            'description' => 'Explore local businesses, shops, services, and places in Ujjain with reviews and interactive map.',
        ]);
    }
}
