<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $feedUrl = 'https://rss.app/feeds/RoHC1UMGIDOFwozl.xml';

        $ujjainCategoryId = DB::table('categories')
            ->where('slug', 'ujjain-news')
            ->value('id');

        $existing = DB::table('news_sources')
            ->where('website_url', 'like', '%groups/UjjainWale%')
            ->orWhere('name', 'Ujjainwale FB')
            ->first();

        if ($existing) {
            DB::table('news_sources')
                ->where('id', $existing->id)
                ->update([
                    'name' => 'Ujjainwale FB',
                    'source_type' => 'rss',
                    'feed_url' => $existing->feed_url ?: $feedUrl,
                    'website_url' => $existing->website_url ?: 'https://www.facebook.com/groups/UjjainWale?ref=1',
                    'active' => true,
                    'default_category_id' => $existing->default_category_id ?: $ujjainCategoryId,
                    'updated_at' => now(),
                ]);

            return;
        }

        DB::table('news_sources')->insert([
            'name' => 'Ujjainwale FB',
            'source_type' => 'rss',
            'feed_url' => $feedUrl,
            'website_url' => 'https://www.facebook.com/groups/UjjainWale?ref=1',
            'active' => true,
            'default_category_id' => $ujjainCategoryId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('news_sources')
            ->where('name', 'Ujjainwale FB')
            ->where('feed_url', 'https://rss.app/feeds/RoHC1UMGIDOFwozl.xml')
            ->update([
                'feed_url' => null,
                'updated_at' => now(),
            ]);
    }
};
