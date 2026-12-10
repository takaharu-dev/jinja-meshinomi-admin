<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 公開サイトの詳細ページに地図を出すための位置。分からない神社は空のまま（地図の代わりに住所で検索するリンクを出す）
        Schema::table('shrines', function (Blueprint $table) {
            $table->decimal('latitude', 9, 6)->nullable()->after('official_url')->comment('緯度（世界測地系）。null なら詳細ページに地図を埋め込まない');
            $table->decimal('longitude', 9, 6)->nullable()->after('latitude')->comment('経度（世界測地系）');
        });
    }

    public function down(): void
    {
        Schema::table('shrines', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude']);
        });
    }
};
