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
            $table->string('author_name')->nullable()->after('news_source_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('external_headlines', function (Blueprint $table): void {
            $table->dropColumn('author_name');
        });
    }
};
