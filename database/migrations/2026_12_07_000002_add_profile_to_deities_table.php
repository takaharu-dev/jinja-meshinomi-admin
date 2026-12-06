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
            $table->string('summary')->nullable()->after('kana')->comment('ひとこと紹介（一覧・meta description に使う）');
            $table->string('aliases')->nullable()->after('summary')->comment('別名（「・」区切り）');
            $table->text('description')->nullable()->after('aliases')->comment('紹介文（段落は空行区切り）');
            $table->text('myth')->nullable()->after('description')->comment('神話・伝承の話（段落は空行区切り）');
        });

        Schema::create('deity_worry', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deity_id')->constrained()->cascadeOnDelete();
            $table->foreignId('worry_id')->constrained()->restrictOnDelete();
            $table->timestamps();

            $table->unique(['deity_id', 'worry_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deity_worry');
        Schema::table('deities', function (Blueprint $table) {
            $table->dropColumn(['summary', 'aliases', 'description', 'myth']);
        });
    }
};
