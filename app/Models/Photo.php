<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasSortOrder;
use App\Support\PhotoOptimizer;
use Database\Factories\PhotoFactory;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;

/**
 * 神社・参拝記録・お店・祭神・地酒・特集の写真。
 * フリー素材のときは credit（撮影者）・license・source_url を入れ、本体で出典として表示する。
 */
#[Fillable(['path', 'width', 'height', 'caption', 'credit', 'license', 'source_url', 'sort_order'])]
class Photo extends Model
{
    /** @use HasFactory<PhotoFactory> */
    use HasFactory, HasSortOrder;

    protected static function booted(): void
    {
        // 写真を差し替えたら、幅・高さを入れ直す（幅を縮めた写真の srcset に使う）
        static::saving(function (Photo $photo) {
            if ($photo->isDirty('path') && ! $photo->isDirty('width')) {
                $photo->fillSize();
            }
        });

        // レコードを消したらファイルも消す（幅を縮めた写真も）
        static::deleted(function (Photo $photo) {
            self::disk()->delete($photo->allPaths());
        });
    }

    /**
     * 写真を置くディスク。config/admin.php の photos.disk（本番は s3＝Cloudflare R2）。
     */
    public static function disk(): Filesystem
    {
        return Storage::disk(config('admin.photos.disk'));
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function photoable(): MorphTo
    {
        return $this->morphTo();
    }

    public function url(): string
    {
        return self::disk()->url($this->path);
    }

    /**
     * 写真のファイルと、幅を縮めた写真のファイル（あるかもしれないもの全部）のパス。
     *
     * @return list<string>
     */
    public function allPaths(): array
    {
        if (! str_ends_with($this->path, '.webp')) {
            return [$this->path];
        }

        return [
            $this->path,
            ...array_map(fn (int $w) => PhotoOptimizer::variantPath($this->path, $w), PhotoOptimizer::VARIANT_WIDTHS),
        ];
    }

    /**
     * ファイルを読んで width・height を入れる。読めなければ空にする。
     */
    public function fillSize(): void
    {
        $contents = self::disk()->exists($this->path) ? self::disk()->get($this->path) : null;
        $size = $contents === null ? null : PhotoOptimizer::sizeOf($contents);

        $this->width = $size['width'] ?? null;
        $this->height = $size['height'] ?? null;
    }
}
