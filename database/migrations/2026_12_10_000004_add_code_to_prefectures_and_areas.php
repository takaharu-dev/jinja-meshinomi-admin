<?php

declare(strict_types=1);

use App\Support\LocalGovernmentCode;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 並び順の代わりに、全国地方公共団体コードの順に並べる（#61）
        Schema::table('prefectures', function (Blueprint $table) {
            $table->char('code', 2)->nullable()->unique()->after('id')->comment('都道府県コード（01〜47）。この順に並べる');
        });
        Schema::table('areas', function (Blueprint $table) {
            $table->char('code', 5)->nullable()->unique()->after('prefecture_id')->comment('市区町村コード（5桁。例：13101）。この順に並べる');
        });

        // 都道府県は名前からコードを入れる
        foreach (LocalGovernmentCode::PREFECTURES as $label => $code) {
            DB::table('prefectures')->where('label', $label)->whereNull('code')->update(['code' => $code]);
        }
    }

    public function down(): void
    {
        Schema::table('areas', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn('code');
        });
        Schema::table('prefectures', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn('code');
        });
    }
};
