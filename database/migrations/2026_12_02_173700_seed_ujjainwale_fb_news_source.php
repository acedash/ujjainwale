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
        $exists = DB::table('news_sources')
            ->where('website_url', 'like', '%groups/UjjainWale%')
            ->orWhere('name', 'Ujjainwale FB')
            ->exists();

        if ($exists) {
            return;
        }

        $ujjainCategoryId = DB::table('categories')
            ->where('slug', 'ujjain-news')
            ->value('id');

        DB::table('news_sources')->insert([
            'name' => 'Ujjainwale FB',
            'source_type' => 'rss',
            'feed_url' => null,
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
            ->where('website_url', 'https://www.facebook.com/groups/UjjainWale?ref=1')
            ->delete();
    }
};
