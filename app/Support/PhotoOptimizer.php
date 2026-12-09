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
 *
 * 一覧のサムネイルやスマホでは 1600 ピクセルでも大きすぎるので、幅を VARIANT_WIDTHS に縮めた写真も
 * 「元のパスの .webp を -w{幅}.webp にしたパス」に保存する（例：photos/abc.webp → photos/abc-w480.webp）。
 * 公開サイトは写真の幅（photos.width）を見て、それより小さい幅の写真を srcset で使う。
 */
final class PhotoOptimizer
{
    /** 長い辺の上限（ピクセル）。高解像度の画面でもきれいに見える大きさ */
    public const int MAX_EDGE = 1600;

    /** WebP の画質（0〜100）。写真なら 80 で見た目はほぼ変わらない */
    public const int QUALITY = 80;

    /**
     * 縮めた写真の幅（ピクセル）。元の写真の幅より小さいものだけ作る。
     * 480：スマホの一覧のサムネイル、960：スマホの詳細ページ・PC の一覧
     *
     * @var list<int>
     */
    public const array VARIANT_WIDTHS = [480, 960];

    /**
     * 保存する写真に付けるキャッシュの指定。
     * ファイル名は毎回ランダムで、同じ名前のまま中身が変わることはないので、1年キャッシュさせてよい。
     */
    public const string CACHE_CONTROL = 'public, max-age=31536000, immutable';

    /** 大きな写真（4800万画素など）を開けるだけのメモリ */
    private const string MEMORY_LIMIT = '1024M';

    /**
     * 画像の中身を縮めて WebP にし、写真のディスク（config/admin.php の photos）に保存してパスを返す。
     * 幅を縮めた写真（VARIANT_WIDTHS）も一緒に保存する。
     */
    public function store(string $contents): string
    {
        return $this->storeWithSize($contents)['path'];
    }

    /**
     * store と同じ。保存した写真の幅・高さも返す（photos.width・height に入れる）。
     *
     * @return array{path: string, width: int, height: int}
     */
    public function storeWithSize(string $contents): array
    {
        $path = config('admin.photos.directory').'/'.Str::random(40).'.webp';
        $image = $this->decode($contents);
        $image = $this->resize($this->orient($image, $contents), self::MAX_EDGE);

        $this->put($path, $this->encode($image));
        $this->storeVariants($path, $image);

        return ['path' => $path, 'width' => imagesx($image), 'height' => imagesy($image)];
    }

    /**
     * もう保存してある WebP（$path）から、幅を縮めた写真を作り直して保存する。写真の幅・高さを返す。
     * 前からある写真に、縮めた写真を足すときに使う（photos:variants）。
     *
     * @return array{width: int, height: int}
     */
    public function storeVariantsFor(string $path, string $contents): array
    {
        $image = $this->decode($contents);
        $this->storeVariants($path, $image);

        return ['width' => imagesx($image), 'height' => imagesy($image)];
    }

    /**
     * 幅を縮めた写真のパス（例：photos/abc.webp, 480 → photos/abc-w480.webp）。
     */
    public static function variantPath(string $path, int $width): string
    {
        return preg_replace('/\.webp$/', '', $path)."-w{$width}.webp";
    }

    /**
     * 幅 $width の写真に対して作る、縮めた写真の幅。
     *
     * @return list<int>
     */
    public static function variantWidthsFor(int $width): array
    {
        return array_values(array_filter(self::VARIANT_WIDTHS, fn (int $w) => $w < $width));
    }

    /**
     * 写真の幅・高さ。画像として読めなければ null。
     *
     * @return array{width: int, height: int}|null
     */
    public static function sizeOf(string $contents): ?array
    {
        $info = @getimagesizefromstring($contents);

        return $info === false ? null : ['width' => $info[0], 'height' => $info[1]];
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
        $image = $this->decode($contents);

        return $this->encode($this->resize($this->orient($image, $contents), self::MAX_EDGE));
    }

    private function decode(string $contents): GdImage
    {
        $this->raiseMemoryLimit();

        $image = @imagecreatefromstring($contents);
        if (! $image instanceof GdImage) {
            throw new InvalidArgumentException('画像として読み込めませんでした');
        }

        return $image;
    }

    private function encode(GdImage $image): string
    {
        ob_start();
        $ok = imagewebp($image, null, self::QUALITY);
        $webp = (string) ob_get_clean();

        if (! $ok || $webp === '') {
            throw new RuntimeException('WebP に変換できませんでした');
        }

        return $webp;
    }

    private function put(string $path, string $webp): void
    {
        if (! Photo::disk()->put($path, $webp, self::writeOptions())) {
            throw new RuntimeException("写真を保存できませんでした: {$path}");
        }
    }

    /** 幅を縮めた写真を保存する（元の写真より小さい幅だけ） */
    private function storeVariants(string $path, GdImage $image): void
    {
        $width = imagesx($image);
        $height = imagesy($image);
        foreach (self::variantWidthsFor($width) as $w) {
            $h = max(1, (int) round($height * $w / $width));
            $this->put(self::variantPath($path, $w), $this->encode($this->scale($image, $w, $h)));
        }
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

    /** 長い辺が $maxEdge を超えていれば縮める */
    private function resize(GdImage $image, int $maxEdge): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = $maxEdge / max($width, $height);

        if ($scale >= 1) {
            return $image;
        }

        return $this->scale($image, max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
    }

    private function scale(GdImage $image, int $newWidth, int $newHeight): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);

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
