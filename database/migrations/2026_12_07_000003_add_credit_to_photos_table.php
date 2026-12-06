<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // フリー素材（Wikimedia Commons など）は、撮影者とライセンスを表示するのが使う条件。自分で撮った写真は空のまま
        Schema::table('photos', function (Blueprint $table) {
            $table->string('credit')->nullable()->after('caption')->comment('撮影者・作者（フリー素材のとき）');
            $table->string('license')->nullable()->after('credit')->comment('ライセンス（例：CC BY-SA 4.0）');
            $table->string('source_url', 2048)->nullable()->after('license')->comment('元のページの URL');
        });
    }

    public function down(): void
    {
        Schema::table('photos', function (Blueprint $table) {
            $table->dropColumn(['credit', 'license', 'source_url']);
        });
    }
};
