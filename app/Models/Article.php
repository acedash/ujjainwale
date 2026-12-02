<?php

namespace App\Models;

use App\Jobs\PostArticleToFacebook;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;
use Spatie\Tags\HasTags;

class Article extends Model implements HasMedia
{
    use HasFactory, HasSlug, HasTags, InteractsWithMedia;

    protected $fillable = ['author_id', 'title', 'slug', 'body', 'published_at', 'status', 'dek', 'meta_title', 'meta_description', 'is_featured'];

    protected $casts = [
        'published_at' => 'datetime',
        'is_featured' => 'boolean',
    ];

    public function scopePublished($query)
    {
        return $query->where('status', 'published')
            ->where('published_at', '<=', now());
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('featured_image')->singleFile();
    }

    protected static function booted()
    {
        static::saving(function ($article) {
            if ($article->status === 'published' && is_null($article->published_at)) {
                $article->published_at = now();
            }
        });

        static::saved(function ($article) {
            // Check if it was just published and is set to post to facebook
            if (
                $article->status === 'published' &&
                $article->post_to_facebook &&
                ! $article->posted_to_facebook
            ) {
                // If the status just changed to published in this request, dispatch the job
                if ($article->wasChanged('status') || $article->wasRecentlyCreated) {
                    PostArticleToFacebook::dispatch($article);
                }
            }
        });
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('title')
            ->saveSlugsTo('slug');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    public function neighborhoods(): BelongsToMany
    {
        return $this->belongsToMany(Neighborhood::class);
    }

    public function mentionedBusinesses(): MorphToMany
    {
        return $this->morphedByMany(Business::class, 'mentionable', 'mentions');
    }

    /**
     * Format raw or WordPress-imported article content into structured HTML paragraphs.
     */
    public function getFormattedBodyAttribute(): string
    {
        $content = trim(str_replace(["\r\n", "\r"], "\n", (string) $this->body));

        if ($content === '') {
            return '';
        }

        // Convert standalone dashed separator lines into clean <hr> dividers
        $content = preg_replace('/^[ \t]*-{4,}[ \t]*$/m', "\n\n<hr>\n\n", $content);

        // If body already uses <p> tags (e.g. Tiptap or WordPress block HTML), preserve tags
        // while turning bare single line breaks inside <p> blocks (such as poetry stanzas) into <br>.
        if (preg_match('/<p\b/i', $content)) {
            return (string) preg_replace_callback('/(<p\b[^>]*>)(.*?)(<\/p>)/is', function (array $matches): string {
                $inner = preg_replace('/(?<!>|\n)\n(?!\n|<)/', "<br>\n", trim($matches[2]));

                return $matches[1].$inner.$matches[3];
            }, $content);
        }

        // Unwrap legacy Facebook/WordPress wrapper divs so paragraphs inside them format cleanly
        $content = preg_replace('/<\/?div\b[^>]*>/i', "\n\n", $content);

        // Normalize breaks around standalone block-level elements
        $blockPattern = '/\n{2,}/';
        $blocks = preg_split($blockPattern, $content) ?: [];
        $htmlBlocks = [];

        foreach ($blocks as $block) {
            $block = trim($block);
            if ($block === '') {
                continue;
            }

            if (preg_match('/^<(?:h[1-6]|ul|ol|blockquote|pre|table|figure|hr|section|article|iframe)\b/i', $block)) {
                $htmlBlocks[] = $block;
            } else {
                // Keep deliberate single line breaks (e.g. Q&A or poems) using <br>
                $formattedLines = preg_replace('/\n/', "<br>\n", $block);
                $htmlBlocks[] = '<p>'.$formattedLines.'</p>';
            }
        }

        return implode("\n\n", $htmlBlocks);
    }

    /**
     * Estimate reading time in minutes for Hindi & English copy.
     */
    public function getReadingTimeAttribute(): int
    {
        $plainText = trim(strip_tags((string) $this->body));
        if ($plainText === '') {
            return 1;
        }

        // Count Unicode words accurately (supports Devanagari + Latin)
        preg_match_all('/[\p{L}\p{N}]+/u', $plainText, $matches);
        $wordCount = count($matches[0]);

        return max(1, (int) ceil($wordCount / 180));
    }
}
