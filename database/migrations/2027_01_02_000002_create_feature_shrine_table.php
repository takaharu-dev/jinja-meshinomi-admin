<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 手で選ぶ特集（features.is_curated）に並べる神社と、神社ごとの文章
        Schema::create('feature_shrine', function (Blueprint $table) {
            $table->id();
            $table->foreignId('feature_id')->constrained()->cascadeOnDelete();
            // 記事に書いた神社が黙って消えないように、特集で使っている神社は削除できない
            $table->foreignId('shrine_id')->constrained()->restrictOnDelete();
            $table->string('heading')->nullable()->comment('神社名のあとに出す見出し（例：登って、登って、その先に）');
            $table->text('body')->nullable()->comment('本文。段落は空行区切り');
            $table->unsignedTinyInteger('difficulty')->nullable()->comment('きつさ（1〜3）。null なら出さない');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['feature_id', 'shrine_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feature_shrine');
    }
};
