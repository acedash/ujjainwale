<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExternalHeadline extends Model
{
    use HasFactory;

    protected $fillable = [
        'news_source_id',
        'title',
        'original_snippet',
        'ai_summary',
        'source_url',
        'thumbnail_url',
        'guid',
        'published_at',
        'fetched_at',
        'is_featured',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'fetched_at' => 'datetime',
        'is_featured' => 'boolean',
    ];

    public function newsSource(): BelongsTo
    {
        return $this->belongsTo(NewsSource::class);
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class);
    }

    /**
     * Scope headlines belonging to Facebook Page or Facebook Group sources.
     */
    public function scopeFromFacebook(Builder $query): Builder
    {
        return $query->whereHas('newsSource', fn (Builder $q) => $q->facebookSources());
    }

    /**
     * Scope headlines to Ujjain-related news by category tag or city keywords.
     */
    public function scopeUjjainRelated(Builder $query): Builder
    {
        $keywords = [
            'उज्जैन', 'ujjain', 'महाकाल', 'mahakal', 'क्षिप्रा', 'शिप्रा', 'shipra', 'kshipra',
            'सिंहस्थ', 'simhastha', 'रामघाट', 'कालभैरव', 'हरसिद्धि', 'मंगलनाथ', 'चिंतामण',
            'फ्रीगंज', 'freeganj', 'नानाखेड़ा', 'nanakheda', 'माधव नगर', 'चिमनगंज',
            'बड़नगर', 'खाचरौद', 'महिदपुर', 'तराना', 'घट्टिया', 'नागदा', 'उन्हेल', 'चरक',
        ];

        return $query->where(function (Builder $q) use ($keywords): void {
            $q->whereHas('categories', fn (Builder $catQuery) => $catQuery->where('slug', 'ujjain-news'));

            foreach ($keywords as $word) {
                $q->orWhere('title', 'like', '%'.$word.'%')
                    ->orWhere('original_snippet', 'like', '%'.$word.'%');
            }
        });
    }

    /**
     * Format aggregated snippet text into clean, readable HTML paragraphs.
     */
    public function getFormattedSnippetAttribute(): string
    {
        $text = trim(strip_tags(str_replace(["\r\n", "\r"], "\n", (string) $this->original_snippet)));

        if ($text === '') {
            return '';
        }

        if (str_contains($text, "\n")) {
            $blocks = preg_split('/\n+/', $text) ?: [];
            $paragraphs = array_filter(array_map(fn (string $b): string => trim($b), $blocks));

            return implode("\n", array_map(fn (string $p): string => '<p>'.e($p).'</p>', $paragraphs));
        }

        // Break dense single-block news summaries into 3-4 sentence paragraphs for readability
        $sentences = preg_split('/(?<=[।.!?])\s+/u', $text) ?: [$text];
        if (count($sentences) >= 5) {
            $chunks = array_chunk($sentences, 3);
            $paragraphs = array_map(fn (array $chunk): string => implode(' ', $chunk), $chunks);

            return implode("\n", array_map(fn (string $p): string => '<p>'.e($p).'</p>', $paragraphs));
        }

        return '<p>'.e($text).'</p>';
    }

    /**
     * Estimate reading time in minutes.
     */
    public function getReadingTimeAttribute(): int
    {
        $text = trim(strip_tags((string) ($this->ai_summary.' '.$this->original_snippet)));
        if ($text === '') {
            return 1;
        }

        preg_match_all('/[\p{L}\p{N}]+/u', $text, $matches);

        return max(1, (int) ceil(count($matches[0]) / 180));
    }
}
