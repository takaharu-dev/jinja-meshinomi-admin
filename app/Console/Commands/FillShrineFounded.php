<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Shrine;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('shrines:fill-founded
    {file=database/data/shrine_founded.csv : 神社のパス・創建年・創建のいきさつを並べた CSV}
    {--dry-run : 入る値を表示するだけで、何も変えない}')]
#[Description('創建が空の神社に、調べた創建年を入れる（入っているものは上書きしない）')]
class FillShrineFounded extends Command
{
    /** CSV の見出し。path は公開サイトの URL のパス。source は調べた元のページ（DB には入れない） */
    public const array COLUMNS = ['path', 'name', 'founded_year', 'founded_label', 'founded_note', 'source'];

    public function handle(): int
    {
        $path = base_path((string) $this->argument('file'));
        if (! is_file($path)) {
            $this->error("CSV が見つからない: {$path}");

            return self::FAILURE;
        }

        $shrines = Shrine::query()->with('area.prefecture')->get()->keyBy(fn (Shrine $shrine): string => $shrine->publicPath());

        $handle = fopen($path, 'r');
        if (fgetcsv($handle, escape: '') !== self::COLUMNS) {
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
            if (count($row) !== count(self::COLUMNS)) {
                $invalid[] = implode(',', $row);

                continue;
            }
            $data = array_combine(self::COLUMNS, array_map(fn (?string $v): string => trim((string) $v), $row));
            $shrine = $shrines->get($data['path']);
            if ($shrine === null) {
                $missing[] = "{$data['name']}（{$data['path']}）";

                continue;
            }
            if ($data['founded_label'] === '' || preg_match('/^(-?\d{1,4})?$/', $data['founded_year']) !== 1) {
                $invalid[] = "{$data['name']}: {$data['founded_year']} {$data['founded_label']}";

                continue;
            }
            // 管理画面で入れた値と混ざらないよう、どれか1つでも入っていれば丸ごと飛ばす
            if ($shrine->founded_year !== null || filled($shrine->founded_label) || filled($shrine->founded_note)) {
                continue;
            }

            $this->line("{$shrine->name} → {$data['founded_label']}");
            if (! $this->option('dry-run')) {
                $shrine->forceFill([
                    'founded_year' => $data['founded_year'] === '' ? null : (int) $data['founded_year'],
                    'founded_label' => $data['founded_label'],
                    'founded_note' => $data['founded_note'] === '' ? null : $data['founded_note'],
                ])->save();
            }
            $filled++;
        }
        fclose($handle);

        $this->info(($this->option('dry-run') ? '入れる予定: ' : '入れた: ').$filled.'社');
        if ($missing !== []) {
            $this->warn('DB に見つからなかった神社（スラッグや市区町村を変えた？）: '.implode('、', $missing));
        }
        if ($invalid !== []) {
            $this->warn('形がおかしいので入れなかった: '.implode('、', $invalid));
        }

        return self::SUCCESS;
    }
}
