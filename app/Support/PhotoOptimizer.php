<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Photo;
use GdImage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

/**
 * 写真をサイトで出しやすい大きさに縮め、WebP にして保存する。
 *
 * スマホの写真をそのまま上げると数MB〜十数MBになり、サイトの表示が重くなる。
 * サイトで出すのは大きくても幅1000ピクセル前後なので、長い辺を MAX_EDGE まで縮める。
 */
final class PhotoOptimizer
{
    /** 長い辺の上限（ピクセル）。高解像度の画面でもきれいに見える大きさ */
    public const int MAX_EDGE = 1600;

    /** WebP の画質（0〜100）。写真なら 80 で見た目はほぼ変わらない */
    public const int QUALITY = 80;

    /**
     * 保存する写真に付けるキャッシュの指定。
     * ファイル名は毎回ランダムで、同じ名前のまま中身が変わることはないので、1年キャッシュさせてよい。
     */
    public const string CACHE_CONTROL = 'public, max-age=31536000, immutable';

    /** 大きな写真（4800万画素など）を開けるだけのメモリ */
    private const string MEMORY_LIMIT = '1024M';

    /**
     * 画像の中身を縮めて WebP にし、写真のディスク（config/admin.php の photos）に保存してパスを返す。
     */
    public function store(string $contents): string
    {
        $path = config('admin.photos.directory').'/'.Str::random(40).'.webp';

        if (! Photo::disk()->put($path, $this->toWebp($contents), self::writeOptions())) {
            throw new RuntimeException("写真を保存できませんでした: {$path}");
        }

        return $path;
    }

    /**
     * 保存するときの指定。s3（R2）ではオブジェクトの Cache-Control と Content-Type になる。
     *
     * @return array{visibility: string, CacheControl: string, ContentType: string}
     */
    public static function writeOptions(): array
    {
        return [
            'visibility' => 'public',
            'CacheControl' => self::CACHE_CONTROL,
            'ContentType' => 'image/webp',
        ];
    }

    /**
     * 画像（JPEG / PNG / WebP など）を、向きを直して縮めた WebP にする。小さい画像は大きくしない。
     */
    public function toWebp(string $contents): string
    {
        $this->raiseMemoryLimit();

        $image = @imagecreatefromstring($contents);
        if (! $image instanceof GdImage) {
            throw new InvalidArgumentException('画像として読み込めませんでした');
        }

        $image = $this->resize($this->orient($image, $contents));

        ob_start();
        $ok = imagewebp($image, null, self::QUALITY);
        $webp = (string) ob_get_clean();

        if (! $ok || $webp === '') {
            throw new RuntimeException('WebP に変換できませんでした');
        }

        return $webp;
    }

    /**
     * スマホの写真は、横向きのまま保存して「こう回して見せて」という情報（EXIF の Orientation）を付けている。
     * GD はそれを見ないので、先に回しておく（WebP には向きの情報を残さないため）。
     */
    private function orient(GdImage $image, string $contents): GdImage
    {
        if (! str_starts_with($contents, "\xFF\xD8") || ! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data('data://image/jpeg;base64,'.base64_encode($contents));
        $orientation = (int) ($exif['Orientation'] ?? 1);

        // imagerotate の角度は反時計回り
        [$angle, $flip] = match ($orientation) {
            2 => [0, true],
            3 => [180, false],
            4 => [180, true],
            5 => [-90, true],
            6 => [-90, false],
            7 => [90, true],
            8 => [90, false],
            default => [0, false],
        };

        if ($angle !== 0) {
            $rotated = imagerotate($image, $angle, 0);
            if ($rotated instanceof GdImage) {
                $image = $rotated;
            }
        }
        if ($flip) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }

        return $image;
    }

    private function resize(GdImage $image): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = self::MAX_EDGE / max($width, $height);

        if ($scale >= 1) {
            return $image;
        }

        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $resized = imagecreatetruecolor($newWidth, $newHeight);
        // PNG の透明な部分を残す
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        return $resized;
    }

    private function raiseMemoryLimit(): void
    {
        $current = ini_get('memory_limit');
        if ($current === '-1' || $current === false) {
            return;
        }

        if ($this->bytes($current) < $this->bytes(self::MEMORY_LIMIT)) {
            ini_set('memory_limit', self::MEMORY_LIMIT);
        }
    }

    private function bytes(string $value): int
    {
        $value = trim($value);
        $number = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }
}
