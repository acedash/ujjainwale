<?php

use App\Models\Category;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Remove raw RSS path categories such as 'MADHYA-PRADESH/UJJAIN'
        $invalidCategories = Category::where('name', 'like', '%/%')
            ->orWhere('name', 'like', '%MADHYA-PRADESH%')
            ->get();

        foreach ($invalidCategories as $cat) {
            DB::table('category_external_headline')->where('category_id', $cat->id)->delete();
            if (DB::getSchemaBuilder()->hasTable('category_article')) {
                DB::table('category_article')->where('category_id', $cat->id)->delete();
            }
            $cat->delete();
        }

        // 2. Ensure core news categories exist with canonical slugs
        $coreCategories = [
            'ujjain-news' => 'उज्जैन समाचार',
            'city-local' => 'शहर एवं स्थानीय हलचल',
            'crime-safety' => 'अपराध एवं सुरक्षा',
            'dharma-culture' => 'धर्म एवं संस्कृति',
            'politics-governance' => 'राजनीति एवं शासन',
            'business-market' => 'व्यापार एवं उद्योग',
            'sports-news' => 'खेल',
            'weather' => 'मौसम',
        ];

        foreach ($coreCategories as $slug => $name) {
            Category::firstOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'type' => 'both']
            );
        }

        // 3. Deduplicate any categories sharing the exact same name
        $duplicates = Category::select('name')
            ->groupBy('name')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('name');

        foreach ($duplicates as $name) {
            $records = Category::where('name', $name)->orderBy('id')->get();
            $canonical = $records->first();

            foreach ($records->slice(1) as $dup) {
                // Point any external headlines to the canonical category
                $headlineIds = DB::table('category_external_headline')
                    ->where('category_id', $dup->id)
                    ->pluck('external_headline_id');

                foreach ($headlineIds as $hid) {
                    DB::table('category_external_headline')->updateOrInsert(
                        ['category_id' => $canonical->id, 'external_headline_id' => $hid]
                    );
                }

                DB::table('category_external_headline')->where('category_id', $dup->id)->delete();

                // Point any articles to the canonical category
                if (DB::getSchemaBuilder()->hasTable('category_article')) {
                    $articleIds = DB::table('category_article')
                        ->where('category_id', $dup->id)
                        ->pluck('article_id');

                    foreach ($articleIds as $aid) {
                        DB::table('category_article')->updateOrInsert(
                            ['category_id' => $canonical->id, 'article_id' => $aid]
                        );
                    }

                    DB::table('category_article')->where('category_id', $dup->id)->delete();
                }

                $dup->delete();
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op
    }
};
