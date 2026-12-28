<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Prefecture;
use App\Models\Sake;
use App\Models\Shrine;
use App\Support\PhotoOptimizer;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use InvalidArgumentException;
use Throwable;

#[Signature('sakes:fill
    {file=database/data/sakes.csv : 都道府県ごとの地酒を並べた CSV}
    {--photos : 写真もダウンロードして入れる（写真がまだない地酒だけ）}
    {--dry-run : 入る値を表示するだけで、何も変えない}')]
#[Description('まだ登録していない地酒を CSV から入れる（登録済みのものは上書きしない）')]
class FillSakes extends Command
{
    /** CSV の見出し。shrine_path は公開サイトの URL のパス。photo_page は写真の元のページ */
    public const array COLUMNS = [
        'prefecture', 'name', 'brewery', 'municipality', 'shrine_path', 'shrine_note',
        'photo_url', 'photo_caption', 'photo_credit', 'photo_license', 'photo_page',
    ];

    /** 写真の配布元（Wikimedia）は、何のプログラムか分かる名前を付けて、間を空けて取るよう求めている */
    private const string USER_AGENT = 'jinja-meshinomi-admin/1.0 (https://jinja-meshinomi.com)';

    private const int WAIT_SECONDS = 2;

    /** 「しばらく待って」と言われたときに待つ秒数の上限 */
    private const int MAX_RETRY_SECONDS = 60;

    public function handle(PhotoOptimizer $optimizer): int
    {
        $path = base_path((string) $this->argument('file'));
        if (! is_file($path)) {
            $this->error("CSV が見つからない: {$path}");

            return self::FAILURE;
        }

        $handle = fopen($path, 'r');
        if (fgetcsv($handle, escape: '') !== self::COLUMNS) {
            $this->error('CSV の見出しは '.implode(',', self::COLUMNS).' にしてください');

            return self::FAILURE;
        }

        $prefectures = Prefecture::query()->pluck('id', 'label');
        $shrines = Shrine::query()->with('area.prefecture')->get()
            ->mapWithKeys(fn (Shrine $shrine): array => [$shrine->publicPath() => $shrine->id]);

        $created = 0;
        $photos = 0;
        $problems = [];
        while (($row = fgetcsv($handle, escape: '')) !== false) {
            if ($row === [null]) {
                continue;
            }
            if (count($row) !== count(self::COLUMNS)) {
                $problems[] = '列の数が違うので入れなかった: '.implode(',', $row);

                continue;
            }
            $data = array_combine(self::COLUMNS, array_map(fn (?string $v): string => trim((string) $v), $row));
            $label = "{$data['prefecture']} {$data['name']}";

            $prefectureId = $prefectures->get($data['prefecture']);
            if ($prefectureId === null) {
                $problems[] = "都道府県が DB にないので入れなかった: {$label}";

                continue;
            }

            $sake = Sake::query()->where('prefecture_id', $prefectureId)->where('name', $data['name'])->first();
            if ($sake === null) {
                $shrineId = $shrines->get($data['shrine_path']);
                if ($data['shrine_path'] !== '' && $shrineId === null) {
                    $problems[] = "ゆかりの神社が DB に見つからない（{$data['shrine_path']}）: {$label}";
                }

                $this->line("{$label}（{$data['brewery']}・{$data['municipality']}）");
                $created++;
                if (! $this->option('dry-run')) {
                    $sake = Sake::query()->create([
                        'prefecture_id' => $prefectureId,
                        'name' => $data['name'],
                        'brewery' => $data['brewery'],
                        'municipality' => $data['municipality'] ?: null,
                        'shrine_id' => $shrineId,
                        'shrine_note' => $data['shrine_note'] ?: null,
                    ]);
                }
            }

            if (! $this->option('photos') || $data['photo_url'] === '' || $sake?->photos()->exists()) {
                continue;
            }
            if ($this->option('dry-run')) {
                $photos++;

                continue;
            }
            $error = $this->addPhoto($optimizer, $sake, $data);
            if ($error === null) {
                $photos++;
            } else {
                $problems[] = "写真を入れられなかった（{$error}）: {$label}";
            }
        }
        fclose($handle);

        $verb = $this->option('dry-run') ? '入れる予定' : '入れた';
        $this->info("{$verb}: {$created}件");
        if ($this->option('photos')) {
            $this->info("写真を{$verb}: {$photos}枚");
        }
        foreach ($problems as $problem) {
            $this->warn($problem);
        }

        return self::SUCCESS;
    }

    /**
     * 写真をダウンロードし、出典つきで保存する。だめだったら理由を返す（もう一度実行すれば、入らなかった分だけ入る）。
     *
     * @param  array<string, string>  $data
     */
    private function addPhoto(PhotoOptimizer $optimizer, Sake $sake, array $data): ?string
    {
        try {
            $response = Http::withUserAgent(self::USER_AGENT)->timeout(30)
                ->retry(3, function (int $attempt, Throwable $e): int {
                    $wait = $e instanceof RequestException ? (int) $e->response->header('Retry-After') : 0;

                    return min(max($wait, self::WAIT_SECONDS), self::MAX_RETRY_SECONDS) * 1000;
                }, throw: false)
                ->get($data['photo_url']);
            if (! $response->successful()) {
                return 'HTTP '.$response->status();
            }
            $stored = $optimizer->storeWithSize($response->body());
        } catch (ConnectionException) {
            return 'つながらない';
        } catch (InvalidArgumentException $e) {
            return $e->getMessage();
        }

        $sake->photos()->create([
            ...$stored,
            'caption' => $data['photo_caption'] ?: null,
            'credit' => $data['photo_credit'] ?: null,
            'license' => $data['photo_license'] ?: null,
            'source_url' => $data['photo_page'] ?: null,
            'sort_order' => 1,
        ]);
        Sleep::for(self::WAIT_SECONDS)->seconds();

        return null;
    }
}
