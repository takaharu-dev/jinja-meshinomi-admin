<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 産地ごとの地酒。神社ごとの御神酒・おすすめ銘柄は shrine_sakes で、別のもの
        Schema::create('sakes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prefecture_id')->constrained()->restrictOnDelete();
            $table->string('name')->comment('お酒の銘柄（例：浦霞）');
            $table->string('brewery')->comment('酒蔵（例：佐浦）');
            $table->string('municipality')->nullable()->comment('酒蔵のある市区町村（例：塩竈市）。神社のない市区町村もあるので areas とはつながない');
            $table->text('description')->nullable()->comment('紹介文');
            $table->foreignId('shrine_id')->nullable()->comment('ゆかりの神社')->constrained()->nullOnDelete();
            $table->string('shrine_note')->nullable()->comment('ゆかりの神社とのつながり（1〜2文）');
            $table->timestamps();

            $table->unique(['prefecture_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sakes');
    }
};
