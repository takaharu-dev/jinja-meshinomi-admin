<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 公開サイトの詳細ページに出す、神社の公式サイトへのリンク。分からない神社は空のまま
        Schema::table('shrines', function (Blueprint $table) {
            $table->string('official_url', 2048)->nullable()->after('address')->comment('公式サイトの URL。null なら詳細ページに出さない');
        });
    }

    public function down(): void
    {
        Schema::table('shrines', function (Blueprint $table) {
            $table->dropColumn('official_url');
        });
    }
};
