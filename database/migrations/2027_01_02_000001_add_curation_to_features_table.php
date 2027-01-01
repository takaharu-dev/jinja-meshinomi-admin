<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('features', function (Blueprint $table) {
            $table->boolean('is_curated')->default(false)->after('lead')->comment('true なら conditions ではなく feature_shrine の神社を並べる');
            $table->text('closing')->nullable()->after('is_curated')->comment('締めの文章。段落は空行区切り');
            $table->string('meta_description')->nullable()->after('closing')->comment('検索結果に出す説明文。null なら導入文を使う');
        });
    }

    public function down(): void
    {
        Schema::table('features', function (Blueprint $table) {
            $table->dropColumn(['is_curated', 'closing', 'meta_description']);
        });
    }
};
