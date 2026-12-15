<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 公開サイトの詳細ページの「リールで雰囲気を見る」の行き先。登録した神社だけリールの欄・ボタンを出す
        Schema::table('shrines', function (Blueprint $table) {
            $table->string('reel_url', 2048)->nullable()->after('instagram_url')->comment('この神社を紹介した Instagram のリールの URL。null なら詳細ページにリールの欄を出さない');
        });
    }

    public function down(): void
    {
        Schema::table('shrines', function (Blueprint $table) {
            $table->dropColumn('reel_url');
        });
    }
};
