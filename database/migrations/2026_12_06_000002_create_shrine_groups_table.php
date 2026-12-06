<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shrine_groups', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique()->comment('URL に使う ID（例：tokyo-jissha）');
            $table->string('name')->unique()->comment('表示名（例：東京十社）');
            $table->text('description')->nullable()->comment('くくりの説明');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('shrine_shrine_group', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shrine_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shrine_group_id')->constrained()->restrictOnDelete();
            $table->timestamps();

            $table->unique(['shrine_id', 'shrine_group_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shrine_shrine_group');
        Schema::dropIfExists('shrine_groups');
    }
};
