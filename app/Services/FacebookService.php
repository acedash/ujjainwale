<?php

namespace App\Services;

use App\Models\Article;
use App\Models\NewsSource;
use App\Models\SocialAccount;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class FacebookService
{
    private const GRAPH_BASE_URL = 'https://graph.facebook.com/v19.0';

    /**
     * Post an article to all configured or connected Facebook Pages.
     */
    public function postArticle(Article $article): bool
    {
        $socialAccount = SocialAccount::where('provider', 'facebook')
            ->where('user_id', $article->author_id)
            ->first() ?? SocialAccount::where('provider', 'facebook')->first();

        $targets = $this->resolvePublishTargets($socialAccount);

        if ($targets === []) {
            Log::warning('Facebook posting failed: No configured Page ID, active Facebook Page source, or connected SocialAccount.');

            return false;
        }

        $excerpt = trim((string) ($article->dek ?: Str::limit(strip_tags((string) $article->body), 220)));
        $message = $excerpt !== '' ? trim($article->title."\n\n".$excerpt) : trim((string) $article->title);
        $articleUrl = route('articles.show', $article->slug);
        $postedCount = 0;

        foreach ($targets as $pageId => $accessToken) {
            if (empty($accessToken)) {
                continue;
            }

            try {
                $response = Http::timeout(10)->post(self::GRAPH_BASE_URL."/{$pageId}/feed", [
                    'message' => $message,
                    'link' => $articleUrl,
                    'access_token' => $accessToken,
                ]);

                if ($response->successful()) {
                    $postedCount++;
                    Log::info("Successfully posted article '{$article->title}' to Facebook Page {$pageId}");
                } else {
                    Log::error("Facebook posting failed for Page {$pageId}: ".$response->body());
                }
            } catch (Exception $e) {
                Log::error("Facebook posting failed for Page {$pageId} with exception: ".$e->getMessage());
            }
        }

        return $postedCount > 0;
    }

    /**
     * Collect all active Facebook Pages (from NewsSource, .env config, and connected OAuth account).
     *
     * @return array<string, string> Map of page_id => page_access_token
     */
    protected function resolvePublishTargets(?SocialAccount $socialAccount): array
    {
        $targets = [];

        $pageSources = NewsSource::where('source_type', NewsSource::TYPE_FACEBOOK_PAGE)
            ->where('active', true)
            ->whereNotNull('facebook_page_id')
            ->get();

        foreach ($pageSources as $source) {
            $pageId = (string) $source->facebook_page_id;
            $token = $this->resolvePageAccessToken($pageId, $source->facebook_page_token ?: null);
            if ($pageId !== '' && filled($token)) {
                $targets[$pageId] = (string) $token;
            }
        }

        $configuredPageId = (string) config('services.facebook.page_id');
        if ($configuredPageId !== '' && ! isset($targets[$configuredPageId])) {
            $token = $this->resolvePageAccessToken($configuredPageId) ?? $socialAccount?->access_token;
            if (filled($token)) {
                $targets[$configuredPageId] = (string) $token;
            }
        }

        if ($targets === [] && $socialAccount?->access_token) {
            foreach ($this->getManagedPages($socialAccount) as $page) {
                if (! empty($page['id']) && ! empty($page['access_token'])) {
                    $targets[(string) $page['id']] = (string) $page['access_token'];
                }
            }
        }

        return $targets;
    }

    /**
     * Retrieve Facebook Pages managed by the connected Facebook account.
     *
     * @return array<int, array{id: string, name: string, access_token: ?string, link: ?string, picture_url: ?string}>
     */
    public function getManagedPages(?SocialAccount $account = null): array
    {
        $account ??= SocialAccount::where('provider', 'facebook')->first();

        if (! $account || ! $account->access_token) {
            return [];
        }

        try {
            $response = Http::timeout(10)->get(self::GRAPH_BASE_URL.'/me/accounts', [
                'fields' => 'id,name,access_token,link,picture{url}',
                'access_token' => $account->access_token,
            ]);

            if (! $response->successful()) {
                Log::warning('Failed to load managed Facebook pages: '.$response->body());

                return [];
            }

            $pages = [];
            foreach ($response->json('data', []) as $page) {
                if (empty($page['id']) || empty($page['name'])) {
                    continue;
                }

                $pages[] = [
                    'id' => (string) $page['id'],
                    'name' => (string) $page['name'],
                    'access_token' => $page['access_token'] ?? null,
                    'link' => $page['link'] ?? "https://www.facebook.com/{$page['id']}",
                    'picture_url' => $page['picture']['data']['url'] ?? null,
                ];
            }

            return $pages;
        } catch (Exception $e) {
            Log::warning('Error listing managed Facebook pages: '.$e->getMessage());

            return [];
        }
    }

    /**
     * Resolve a valid Page Access Token for a Facebook Page ID.
     */
    public function resolvePageAccessToken(string $pageId, ?string $explicitToken = null): ?string
    {
        if (filled($explicitToken)) {
            return $explicitToken;
        }

        $configuredPageId = (string) config('services.facebook.page_id');
        $configuredPageToken = config('services.facebook.page_access_token');
        if ($configuredPageId !== '' && $configuredPageId === $pageId && filled($configuredPageToken)) {
            return (string) $configuredPageToken;
        }

        $socialAccount = SocialAccount::where('provider', 'facebook')->first();
        if (! $socialAccount || ! $socialAccount->access_token) {
            return null;
        }

        foreach ($this->getManagedPages($socialAccount) as $page) {
            if ($page['id'] === $pageId && ! empty($page['access_token'])) {
                return $page['access_token'];
            }
        }

        return $socialAccount->access_token;
    }

    /**
     * Fetch recent feed posts from a Facebook Page via the Graph API.
     *
     * @return array<int, array{guid: string, author_name: ?string, title: string, original_snippet: string, source_url: string, thumbnail_url: ?string, published_at: ?string}>
     */
    public function fetchPagePosts(string $pageId, ?string $explicitToken = null, int $limit = 20): array
    {
        $accessToken = $this->resolvePageAccessToken($pageId, $explicitToken);

        if (! $accessToken) {
            Log::warning("Facebook Page fetch skipped for {$pageId}: No access token available.");

            return [];
        }

        try {
            $response = Http::timeout(15)->get(self::GRAPH_BASE_URL."/{$pageId}/posts", [
                'fields' => 'id,message,story,created_time,permalink_url,full_picture,from{name},attachments{media,title,description,url}',
                'limit' => $limit,
                'access_token' => $accessToken,
            ]);

            if (! $response->successful()) {
                Log::error("Facebook Page fetch failed for {$pageId}: ".$response->body());

                return [];
            }

            $items = [];
            foreach ($response->json('data', []) as $post) {
                if (empty($post['id'])) {
                    continue;
                }

                $message = trim((string) ($post['message'] ?? ''));
                $attachment = $post['attachments']['data'][0] ?? [];
                $attachmentTitle = trim((string) ($attachment['title'] ?? ''));
                $attachmentDesc = trim((string) ($attachment['description'] ?? ''));
                $story = trim((string) ($post['story'] ?? ''));

                $snippet = $message !== '' ? $message : ($attachmentDesc !== '' ? $attachmentDesc : $story);
                $titleSource = $message !== '' ? $message : ($attachmentTitle !== '' ? $attachmentTitle : $story);

                if ($titleSource === '' && $snippet === '') {
                    continue;
                }

                // Derive clean headline from the first non-empty line of the post
                $lines = array_values(array_filter(array_map('trim', explode("\n", $titleSource))));
                $headlineText = $lines[0] ?? $titleSource;
                $title = Str::limit($headlineText, 140, '...');

                $thumbnail = $post['full_picture']
                    ?? ($attachment['media']['image']['src'] ?? null);

                $publishedAt = ! empty($post['created_time'])
                    ? Carbon::parse($post['created_time'])->utc()->format('Y-m-d H:i:s')
                    : now()->format('Y-m-d H:i:s');

                $authorName = trim((string) ($post['from']['name'] ?? ''));

                $items[] = [
                    'guid' => 'fb_'.$post['id'],
                    'author_name' => $authorName !== '' ? $authorName : null,
                    'title' => $title,
                    'original_snippet' => $snippet !== '' ? $snippet : $title,
                    'source_url' => (string) ($post['permalink_url'] ?? "https://www.facebook.com/{$post['id']}"),
                    'thumbnail_url' => $thumbnail ? (string) $thumbnail : null,
                    'published_at' => $publishedAt,
                ];
            }

            return $items;
        } catch (Exception $e) {
            Log::error("Facebook Page fetch exception for {$pageId}: ".$e->getMessage());

            return [];
        }
    }
}
