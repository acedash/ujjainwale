<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ExternalHeadline extends Model
{
    use HasFactory;

    protected $fillable = [
        'news_source_id',
        'title',
        'original_snippet',
        'ai_summary',
        'embed_html',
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

    protected static function booted(): void
    {
        static::creating(function (ExternalHeadline $headline): void {
            if (empty($headline->guid)) {
                $headline->guid = 'manual_'.Str::uuid();
            }

            if (empty($headline->fetched_at)) {
                $headline->fetched_at = now();
            }

            if (empty($headline->published_at)) {
                $headline->published_at = now();
            }
        });
    }

    /**
     * Normalize a pasted Facebook Embed Code (iframe or div.fb-post) or post URL
     * into a safe Meta Embedded Post plugin URL.
     */
    public static function normalizeFacebookEmbed(?string $raw): ?string
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return null;
        }

        if (preg_match('/<iframe[^>]+src=["\']([^"\']+)["\']/i', $raw, $match)) {
            $src = html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if (static::isValidFacebookPluginUrl($src)) {
                return $src;
            }
        }

        if (static::isValidFacebookPluginUrl($raw)) {
            return $raw;
        }

        $postUrl = static::extractFacebookPostUrl($raw);
        if (! $postUrl) {
            return null;
        }

        $isVideo = (bool) preg_match('/\/(videos|reel|watch)\b|fb\.watch/i', $postUrl);
        $endpoint = $isVideo
            ? 'https://www.facebook.com/plugins/video.php'
            : 'https://www.facebook.com/plugins/post.php';

        return $endpoint.'?'.http_build_query([
            'href' => $postUrl,
            'show_text' => 'true',
            'width' => 500,
        ]);
    }

    /**
     * Extract the canonical Facebook post URL from an Embed snippet or direct link.
     */
    public static function extractFacebookPostUrl(?string $raw): ?string
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return null;
        }

        if (preg_match('/data-href=["\']([^"\']+)["\']/i', $raw, $match)) {
            $raw = html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        } elseif (preg_match('/<iframe[^>]+src=["\']([^"\']+)["\']/i', $raw, $match)) {
            $src = html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            parse_str((string) parse_url($src, PHP_URL_QUERY), $queryParams);
            if (! empty($queryParams['href']) && is_string($queryParams['href'])) {
                $raw = $queryParams['href'];
            }
        }

        if (static::isValidFacebookPluginUrl($raw)) {
            parse_str((string) parse_url($raw, PHP_URL_QUERY), $queryParams);
            if (! empty($queryParams['href']) && is_string($queryParams['href'])) {
                $raw = $queryParams['href'];
            }
        }

        if (! filter_var($raw, FILTER_VALIDATE_URL)) {
            return null;
        }

        $host = strtolower((string) parse_url($raw, PHP_URL_HOST));
        if (! preg_match('/(^|\.)(facebook\.com|fb\.com|fb\.watch)$/i', $host)) {
            return null;
        }

        return $raw;
    }

    /**
     * Verify a URL belongs to Meta's official Embedded Post/Video plugin endpoints.
     */
    protected static function isValidFacebookPluginUrl(string $url): bool
    {
        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $path = (string) parse_url($url, PHP_URL_PATH);

        return in_array($host, ['www.facebook.com', 'facebook.com', 'web.facebook.com'], true)
            && in_array($path, ['/plugins/post.php', '/plugins/video.php'], true);
    }

    /**
     * Return a sanitized Meta Embedded Post plugin iframe URL if available.
     */
    public function getFacebookEmbedSrcAttribute(): ?string
    {
        return static::normalizeFacebookEmbed($this->embed_html);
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
