<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Shrine;
use App\Support\Geocoder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('shrines:geocode
    {--all : 緯度・経度が入っている神社も、住所から調べ直して上書きする}
    {--dry-run : 調べた緯度・経度を表示するだけで、何も変えない}')]
#[Description('緯度・経度が空の神社に、住所から調べた緯度・経度を入れる（国土地理院の住所検索 API）')]
class GeocodeShrines extends Command
{
    /** API に負担をかけないよう、1件ごとに空ける時間（マイクロ秒） */
    public const int INTERVAL_MICROSECONDS = 300_000;

    public function handle(Geocoder $geocoder): int
    {
        $shrines = Shrine::query()
            ->when(! $this->option('all'), fn ($query) => $query->whereNull('latitude')->orWhereNull('longitude'))
            ->orderBy('id')
            ->get();

        $filled = 0;
        $failed = [];

        foreach ($shrines as $i => $shrine) {
            if ($i > 0 && ! app()->runningUnitTests()) {
                usleep(self::INTERVAL_MICROSECONDS);
            }

            $location = $geocoder->locate($shrine->address);
            if ($location === null) {
                $failed[] = "{$shrine->name}（{$shrine->address}）";

                continue;
            }

            $this->line("{$shrine->name} → {$location['latitude']}, {$location['longitude']}");
            if (! $this->option('dry-run')) {
                $shrine->forceFill($location)->save();
            }
            $filled++;
        }

        $this->info(($this->option('dry-run') ? '入れる予定: ' : '入れた: ').$filled.'件');
        if ($failed !== []) {
            $this->warn('住所から見つからなかった（管理画面で手入力してください）: '.implode('、', $failed));
        }

        return self::SUCCESS;
    }
}
