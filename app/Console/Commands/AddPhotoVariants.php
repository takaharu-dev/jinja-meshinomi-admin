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

#[Signature('photos:variants
    {--dry-run : 作る写真を表示するだけで、何も変えない}
    {--force : 幅・高さが入っている写真も作り直す}')]
#[Description('前からある写真に、幅を縮めた写真（-w480.webp など）を足し、幅・高さを入れる')]
class AddPhotoVariants extends Command
{
    public function handle(PhotoOptimizer $optimizer): int
    {
        $disk = Photo::disk();
        $photos = Photo::query()
            ->where('path', 'like', '%.webp')
            ->when(! $this->option('force'), fn ($q) => $q->whereNull('width'))
            ->orderBy('id')
            ->get();

        if ($photos->isEmpty()) {
            $this->info('縮めた写真を作る写真はありません。');

            return self::SUCCESS;
        }

        $dryRun = (bool) $this->option('dry-run');
        $failed = 0;

        foreach ($photos as $photo) {
            if ($dryRun) {
                $this->line("作る: #{$photo->id} {$photo->path}");

                continue;
            }

            try {
                $contents = $disk->get($photo->path);
                if ($contents === null) {
                    throw new RuntimeException('ファイルが見つかりません');
                }

                // 先に縮めた写真を保存してから幅を DB に入れる（公開サイトは幅が入っている写真だけ srcset を出す）
                $size = $optimizer->storeVariantsFor($photo->path, $contents);
                $photo->forceFill($size)->saveQuietly();

                $widths = PhotoOptimizer::variantWidthsFor($size['width']);
                $this->line(sprintf(
                    '作った: #%d %s（%d×%d）→ 幅 %s',
                    $photo->id, $photo->path, $size['width'], $size['height'], $widths === [] ? 'なし（小さい写真）' : implode('・', $widths),
                ));
            } catch (Throwable $e) {
                $failed++;
                $this->error("作れなかった: #{$photo->id} {$photo->path}: {$e->getMessage()}");
            }
        }

        if ($dryRun) {
            $this->info("{$photos->count()} 枚に縮めた写真を作ります（--dry-run なので何も変えていません）。");

            return self::SUCCESS;
        }

        $this->info(sprintf('%d 枚に縮めた写真を作りました。', $photos->count() - $failed));

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
