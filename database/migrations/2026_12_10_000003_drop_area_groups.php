<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // エリアグループは本体で使わなくなった（「エリアから探す」は都道府県 → 市区町村の順。#59）
        Schema::table('areas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('area_group_id');
        });
        Schema::dropIfExists('area_groups');
    }

    public function down(): void
    {
        // テーブルと列だけ戻す（消したエリアグループのデータは戻らない）
        Schema::create('area_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::table('areas', function (Blueprint $table) {
            $table->foreignId('area_group_id')->nullable()->after('label')->constrained()->restrictOnDelete();
        });
    }
};
