<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deities', function (Blueprint $table) {
            // 本体の祭神ページの URL（/deities/{slug}）に使う。null なら本体でページを作らない
            $table->string('slug')->nullable()->unique()->after('name')->comment('URL に使う ID（例：sugawaranomichizanekou）');
        });
    }

    public function down(): void
    {
        Schema::table('deities', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};
