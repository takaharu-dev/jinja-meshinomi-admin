<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 都道府県・市区町村はコード（code）の順に並べるので、並び順は使わない（#61・#63）
        Schema::table('prefectures', function (Blueprint $table) {
            $table->dropColumn('sort_order');
        });
        Schema::table('areas', function (Blueprint $table) {
            $table->dropColumn('sort_order');
        });
    }

    public function down(): void
    {
        // 列だけ戻す（値は 0 になる）
        Schema::table('prefectures', function (Blueprint $table) {
            $table->unsignedSmallInteger('sort_order')->default(0);
        });
        Schema::table('areas', function (Blueprint $table) {
            $table->unsignedSmallInteger('sort_order')->default(0);
        });
    }
};
