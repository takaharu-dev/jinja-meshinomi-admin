<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Area;
use App\Models\Shrine;
use App\Support\Geocoder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('areas:fill-codes
    {--dry-run : 調べたコードを表示するだけで、何も変えない}')]
#[Description('市区町村コードが空の市区町村に、国土地理院の API で調べたコードを入れる')]
class FillAreaCodes extends Command
{
    /** API に負担をかけないよう、1件ごとに空ける時間（マイクロ秒） */
    public const int INTERVAL_MICROSECONDS = 300_000;

    public function handle(Geocoder $geocoder): int
    {
        $areas = Area::query()->with('prefecture')->whereNull('code')->orderBy('id')->get();
        $used = Area::query()->whereNotNull('code')->pluck('code')->all();

        $filled = 0;
        $failed = [];

        foreach ($areas as $i => $area) {
            if ($i > 0 && ! app()->runningUnitTests()) {
                usleep(self::INTERVAL_MICROSECONDS);
            }
            $name = $area->prefecture->label.$area->label;

            $code = $this->lookup($geocoder, $area);
            if ($code === null) {
                $failed[] = $name;

                continue;
            }
            if (in_array($code, $used, true)) {
                $failed[] = "{$name}（{$code} はほかの市区町村で使われている）";

                continue;
            }

            $this->line("{$name} → {$code}");
            if (! $this->option('dry-run')) {
                $area->forceFill(['code' => $code])->save();
            }
            $used[] = $code;
            $filled++;
        }

        $this->info(($this->option('dry-run') ? '入れる予定: ' : '入れた: ').$filled.'件');
        if ($failed !== []) {
            $this->warn('コードが分からなかった（管理画面で手入力してください）: '.implode('、', $failed));
        }

        return self::SUCCESS;
    }

    /**
     * 「都道府県名＋市区町村名」の場所 → その市区町村の神社の場所、の順に調べる。
     * 頭2桁が都道府県コードと合わないもの（隣の県の場所に当たったもの）は使わない。
     */
    private function lookup(Geocoder $geocoder, Area $area): ?string
    {
        $candidates = [];
        if ($point = $geocoder->locate($area->prefecture->label.$area->label)) {
            $candidates[] = $point;
        }
        $shrine = Shrine::query()->where('area_id', $area->id)->whereNotNull('latitude')->whereNotNull('longitude')->first();
        if ($shrine !== null) {
            $candidates[] = ['latitude' => $shrine->latitude, 'longitude' => $shrine->longitude];
        }

        foreach ($candidates as $point) {
            $code = $geocoder->municipalityCode($point['latitude'], $point['longitude']);
            if ($code !== null && ($area->prefecture->code === null || str_starts_with($code, $area->prefecture->code))) {
                return $code;
            }
        }

        return null;
    }
}
