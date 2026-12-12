<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Filament\Resources\Shrines\Schemas\ShrineForm;
use App\Models\Shrine;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('shrines:fill-links
    {file=database/data/shrine_links.csv : 神社のパス・公式サイト・公式Instagram を並べた CSV}
    {--dry-run : 入る値を表示するだけで、何も変えない}')]
#[Description('公式サイト・公式Instagram が空の神社に、調べた URL を入れる（入っているものは上書きしない）')]
class FillShrineLinks extends Command
{
    /** CSV の見出し。path は公開サイトの URL のパス（例：/tokyo/minato/atago-jinja） */
    public const array COLUMNS = ['path', 'name', 'official_url', 'instagram_url'];

    public function handle(): int
    {
        $path = base_path((string) $this->argument('file'));
        if (! is_file($path)) {
            $this->error("CSV が見つからない: {$path}");

            return self::FAILURE;
        }

        $shrines = Shrine::query()->with('area.prefecture')->get()->keyBy(fn (Shrine $shrine): string => $shrine->publicPath());

        $handle = fopen($path, 'r');
        $header = fgetcsv($handle, escape: '');
        if ($header !== self::COLUMNS) {
            $this->error('CSV の見出しは '.implode(',', self::COLUMNS).' にしてください');

            return self::FAILURE;
        }

        $filled = 0;
        $missing = [];
        $invalid = [];
        while (($row = fgetcsv($handle, escape: '')) !== false) {
            if ($row === [null]) {
                continue;
            }
            $data = array_combine(self::COLUMNS, array_map(fn (?string $v): string => trim((string) $v), $row));
            $shrine = $shrines->get($data['path']);
            if ($shrine === null) {
                $missing[] = "{$data['name']}（{$data['path']}）";

                continue;
            }

            $changes = [];
            if ($data['official_url'] !== '' && blank($shrine->official_url)) {
                if (preg_match('#^https?://[^\s]+$#', $data['official_url']) === 1) {
                    $changes['official_url'] = $data['official_url'];
                } else {
                    $invalid[] = "{$data['name']}: {$data['official_url']}";
                }
            }
            if ($data['instagram_url'] !== '' && blank($shrine->instagram_url)) {
                if (preg_match(ShrineForm::INSTAGRAM_ACCOUNT_PATTERN, $data['instagram_url']) === 1) {
                    $changes['instagram_url'] = $data['instagram_url'];
                } else {
                    $invalid[] = "{$data['name']}: {$data['instagram_url']}";
                }
            }
            if ($changes === []) {
                continue;
            }

            $this->line($shrine->name.' → '.implode('　', $changes));
            if (! $this->option('dry-run')) {
                $shrine->forceFill($changes)->save();
            }
            $filled++;
        }
        fclose($handle);

        $this->info(($this->option('dry-run') ? '入れる予定: ' : '入れた: ').$filled.'社');
        if ($missing !== []) {
            $this->warn('DB に見つからなかった神社（スラッグや市区町村を変えた？）: '.implode('、', $missing));
        }
        if ($invalid !== []) {
            $this->warn('URL の形がおかしいので入れなかった: '.implode('、', $invalid));
        }

        return self::SUCCESS;
    }
}
