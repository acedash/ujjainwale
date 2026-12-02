<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class NewsSource extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    public const TYPE_RSS = 'rss';

    public const TYPE_FACEBOOK_PAGE = 'facebook_page';

    protected $fillable = [
        'name',
        'source_type',
        'feed_url',
        'website_url',
        'facebook_page_id',
        'facebook_page_token',
        'active',
        'default_category_id',
    ];

    protected $casts = [
        'active' => 'boolean',
        'facebook_page_token' => 'encrypted',
    ];

    /**
     * Scope sources that represent Facebook Pages or Facebook Groups (such as UjjainWale).
     */
    public function scopeFacebookSources(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            $q->where('source_type', self::TYPE_FACEBOOK_PAGE)
                ->orWhere('name', 'like', '%ujjainwale%')
                ->orWhere('name', 'like', '%facebook%')
                ->orWhere('name', 'like', '% fb%')
                ->orWhere('website_url', 'like', '%facebook.com%')
                ->orWhere('feed_url', 'like', '%facebook.com%');
        });
    }

    public function externalHeadlines(): HasMany
    {
        return $this->hasMany(ExternalHeadline::class);
    }

    public function defaultCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'default_category_id');
    }
}
