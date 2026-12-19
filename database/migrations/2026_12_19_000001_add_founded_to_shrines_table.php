<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 公開サイトの神社年表に使う。founded_label が空の神社は年表に出さない
        Schema::table('shrines', function (Blueprint $table) {
            $table->smallInteger('founded_year')->nullable()->after('longitude')->comment('年表で並べるための西暦（紀元前はマイナス）。神代・有史以前は null');
            $table->string('founded_label')->nullable()->after('founded_year')->comment('表示する創建年（例：神護景雲2年（768年））。null なら年表に出さない');
            $table->string('founded_note')->nullable()->after('founded_label')->comment('創建のいきさつ（1〜2文）');
        });
    }

    public function down(): void
    {
        Schema::table('shrines', function (Blueprint $table) {
            $table->dropColumn(['founded_year', 'founded_label', 'founded_note']);
        });
    }
};
