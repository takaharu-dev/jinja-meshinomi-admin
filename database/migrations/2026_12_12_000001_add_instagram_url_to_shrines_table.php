<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 公開サイトの詳細ページで「リールで雰囲気を見る」から開く、その神社を紹介した Instagram のリール。まだない神社は空のまま
        Schema::table('shrines', function (Blueprint $table) {
            $table->string('instagram_url', 2048)->nullable()->after('official_url')->comment('その神社のリールの URL。null ならアカウントのページに飛ばす');
        });
    }

    public function down(): void
    {
        Schema::table('shrines', function (Blueprint $table) {
            $table->dropColumn('instagram_url');
        });
    }
};
