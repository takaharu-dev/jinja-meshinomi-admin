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
            $table->boolean('is_article')->default(false)->after('is_curated')->comment('true なら content の記事を出す（is_curated・conditions は使わない）');
            $table->json('content')->nullable()->after('closing')->comment('自由に書いた記事の本文（TipTap の JSON）');
        });
    }

    public function down(): void
    {
        Schema::table('features', function (Blueprint $table) {
            $table->dropColumn(['is_article', 'content']);
        });
    }
};
