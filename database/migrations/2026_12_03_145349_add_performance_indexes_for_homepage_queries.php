<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('external_headlines', function (Blueprint $table): void {
            $table->index('published_at', 'external_headlines_published_at_idx');
            $table->index('fetched_at', 'external_headlines_fetched_at_idx');
            $table->index(['news_source_id', 'published_at'], 'external_headlines_source_published_idx');
        });

        Schema::table('articles', function (Blueprint $table): void {
            $table->index(['status', 'published_at'], 'articles_status_published_idx');
        });

        Schema::table('businesses', function (Blueprint $table): void {
            $table->index(['status', 'is_featured'], 'businesses_status_featured_idx');
        });

        Schema::table('news_sources', function (Blueprint $table): void {
            $table->index(['active', 'source_type'], 'news_sources_active_type_idx');
        });

        Schema::table('category_external_headline', function (Blueprint $table): void {
            $table->index(['category_id', 'external_headline_id'], 'cat_ext_headline_cat_hl_idx');
            $table->index(['external_headline_id', 'category_id'], 'cat_ext_headline_hl_cat_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('external_headlines', function (Blueprint $table): void {
            $table->dropIndex('external_headlines_published_at_idx');
            $table->dropIndex('external_headlines_fetched_at_idx');
            $table->dropIndex('external_headlines_source_published_idx');
        });

        Schema::table('articles', function (Blueprint $table): void {
            $table->dropIndex('articles_status_published_idx');
        });

        Schema::table('businesses', function (Blueprint $table): void {
            $table->dropIndex('businesses_status_featured_idx');
        });

        Schema::table('news_sources', function (Blueprint $table): void {
            $table->dropIndex('news_sources_active_type_idx');
        });

        Schema::table('category_external_headline', function (Blueprint $table): void {
            $table->dropIndex('cat_ext_headline_cat_hl_idx');
            $table->dropIndex('cat_ext_headline_hl_cat_idx');
        });
    }
};
