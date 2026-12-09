<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Photo;
use App\Support\PhotoOptimizer;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use RuntimeException;
use Throwable;

#[Signature('photos:optimize
    {--dry-run : 変換する写真を表示するだけで、何も変えない}
    {--delete-originals : 変換した元のファイルを消す}')]
#[Description('上がっている写真のうち WebP になっていないものを、縮めて WebP にし直す')]
class OptimizePhotos extends Command
{
    public function handle(PhotoOptimizer $optimizer): int
    {
        $disk = Photo::disk();
        $photos = Photo::query()
            ->where('path', 'not like', '%.webp')
            ->orderBy('id')
            ->get();

        if ($photos->isEmpty()) {
            $this->info('変換する写真はありません。');

            return self::SUCCESS;
        }

        $dryRun = (bool) $this->option('dry-run');
        // 公開サイトの書き出し済みのページは、作り直すまで元のファイルの URL を指している。
        // 消すとそれまで写真が出なくなるので、元のファイルは指定したときだけ消す
        $deleteOriginals = (bool) $this->option('delete-originals');
        $failed = 0;

        foreach ($photos as $photo) {
            $old = $photo->path;

            if ($dryRun) {
                $this->line("変換する: #{$photo->id} {$old}");

                continue;
            }

            try {
                $contents = $disk->get($old);
                if ($contents === null) {
                    throw new RuntimeException('ファイルが見つかりません');
                }

                ['path' => $new, 'width' => $width, 'height' => $height] = $optimizer->storeWithSize($contents);
                // 先に新しいパスを DB に入れてから古いファイルを消す（途中で止まっても写真が消えないように）。
                // saveQuietly：モデルのイベントを動かさない
                $photo->forceFill(['path' => $new, 'width' => $width, 'height' => $height])->saveQuietly();
                if ($deleteOriginals) {
                    $disk->delete($old);
                }

                $this->line(sprintf(
                    '変換した: #%d %s（%s）→ %s（%s）',
                    $photo->id, $old, $this->size(strlen($contents)), $new, $this->size((int) $disk->size($new)),
                ));
            } catch (Throwable $e) {
                $failed++;
                $this->error("変換できなかった: #{$photo->id} {$old}: {$e->getMessage()}");
            }
        }

        if ($dryRun) {
            $this->info("{$photos->count()} 枚を変換します（--dry-run なので何も変えていません）。");

            return self::SUCCESS;
        }

        $this->info(sprintf('%d 枚を変換しました。', $photos->count() - $failed));
        if (! $deleteOriginals) {
            $this->line('元のファイルは残しています。公開サイトを作り直したあとで消してかまいません。');
        }

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function size(int $bytes): string
    {
        return $bytes >= 1024 * 1024
            ? sprintf('%.1fMB', $bytes / 1024 / 1024)
            : sprintf('%dKB', (int) ceil($bytes / 1024));
    }
}
