<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 公開サイトで、写真の枠の大きさ（width・height）と、幅を縮めた写真（srcset）を出すのに使う。
        // 前からある写真は空のまま。php artisan photos:variants で入れる
        Schema::table('photos', function (Blueprint $table) {
            $table->unsignedSmallInteger('width')->nullable()->after('path')->comment('写真の幅（ピクセル）');
            $table->unsignedSmallInteger('height')->nullable()->after('width')->comment('写真の高さ（ピクセル）');
        });
    }

    public function down(): void
    {
        Schema::table('photos', function (Blueprint $table) {
            $table->dropColumn(['width', 'height']);
        });
    }
};
