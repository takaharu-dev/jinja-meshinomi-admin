<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // instagram_url は「神社の公式 Instagram アカウント」の URL として使う（#71。最初はリールの URL として足した）
        Schema::table('shrines', function (Blueprint $table) {
            $table->string('instagram_url', 2048)->nullable()->comment('神社の公式 Instagram アカウントの URL。null なら詳細ページに出さない')->change();
        });
    }

    public function down(): void
    {
        Schema::table('shrines', function (Blueprint $table) {
            $table->string('instagram_url', 2048)->nullable()->comment('その神社のリールの URL。null ならアカウントのページに飛ばす')->change();
        });
    }
};
