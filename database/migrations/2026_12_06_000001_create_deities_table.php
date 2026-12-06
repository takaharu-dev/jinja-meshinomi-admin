<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deities', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique()->comment('神様の名前（例：天照大御神）');
            $table->string('kana')->nullable()->comment('読みがな（例：あまてらすおおみかみ）');
            $table->timestamps();
        });

        Schema::create('shrine_deity', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shrine_id')->constrained()->cascadeOnDelete();
            $table->foreignId('deity_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0)->comment('表示順。先頭を主祭神として出す');
            $table->timestamps();

            $table->unique(['shrine_id', 'deity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shrine_deity');
        Schema::dropIfExists('deities');
    }
};
