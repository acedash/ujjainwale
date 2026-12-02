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
        Schema::table('news_sources', function (Blueprint $table) {
            $table->string('source_type')->default('rss')->after('name');
            $table->string('feed_url')->nullable()->change();
            $table->string('facebook_page_id')->nullable()->after('website_url');
            $table->text('facebook_page_token')->nullable()->after('facebook_page_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('news_sources', function (Blueprint $table) {
            $table->dropColumn(['source_type', 'facebook_page_id', 'facebook_page_token']);
            $table->string('feed_url')->nullable(false)->change();
        });
    }
};
