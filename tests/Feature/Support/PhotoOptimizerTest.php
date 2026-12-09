<?php

declare(strict_types=1);

use App\Models\Photo;
use App\Support\PhotoOptimizer;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
});

/**
 * テスト用の JPEG を作る。orientation を渡すと、スマホの写真のように EXIF の Orientation を付ける。
 */
function fakeJpeg(int $width, int $height, ?int $orientation = null): string
{
    $jpeg = UploadedFile::fake()->image('photo.jpg', $width, $height)->get();

    if ($orientation === null) {
        return $jpeg;
    }

    // EXIF（APP1）：TIFF ヘッダ（ビッグエンディアン）＋ Orientation（0x0112）だけの IFD
    $tiff = "MM\x00\x2A".pack('N', 8)
        .pack('n', 1)
        .pack('nnN', 0x0112, 3, 1).pack('n', $orientation)."\x00\x00"
        .pack('N', 0);
    $app1 = "Exif\x00\x00".$tiff;

    // SOI（FFD8）の直後に差し込む
    return "\xFF\xD8\xFF\xE1".pack('n', strlen($app1) + 2).$app1.substr($jpeg, 2);
}

it('大きな写真は長い辺を MAX_EDGE まで縮めて WebP にする', function () {
    $webp = (new PhotoOptimizer)->toWebp(fakeJpeg(4000, 3000));

    $info = getimagesizefromstring($webp);
    expect($info['mime'])->toBe('image/webp')
        ->and([$info[0], $info[1]])->toBe([PhotoOptimizer::MAX_EDGE, 1200]);
});

it('縦長の写真も長い辺（高さ）で縮める', function () {
    $info = getimagesizefromstring((new PhotoOptimizer)->toWebp(fakeJpeg(1000, 3200)));

    expect([$info[0], $info[1]])->toBe([500, PhotoOptimizer::MAX_EDGE]);
});

it('小さい写真は大きくしない', function () {
    $info = getimagesizefromstring((new PhotoOptimizer)->toWebp(fakeJpeg(800, 600)));

    expect([$info[0], $info[1]])->toBe([800, 600]);
});

it('PNG も WebP にできる', function () {
    $png = UploadedFile::fake()->image('photo.png', 2000, 1000)->get();
    $info = getimagesizefromstring((new PhotoOptimizer)->toWebp($png));

    expect($info['mime'])->toBe('image/webp')
        ->and([$info[0], $info[1]])->toBe([PhotoOptimizer::MAX_EDGE, 800]);
});

it('スマホの写真の向き（EXIF の Orientation）に合わせて回す', function (int $orientation, array $expected) {
    $info = getimagesizefromstring((new PhotoOptimizer)->toWebp(fakeJpeg(400, 200, $orientation)));

    expect([$info[0], $info[1]])->toBe($expected);
})->with([
    'そのまま（1）' => [1, [400, 200]],
    '180度（3）' => [3, [400, 200]],
    '右に90度（6）' => [6, [200, 400]],
    '左に90度（8）' => [8, [200, 400]],
]);

it('画像でないものは変換しない', function () {
    (new PhotoOptimizer)->toWebp('これは画像ではない');
})->throws(InvalidArgumentException::class);

it('写真のディスクとフォルダに WebP で保存する', function () {
    $path = (new PhotoOptimizer)->store(fakeJpeg(3000, 2000));

    expect($path)->toStartWith(config('admin.photos.directory').'/')->toEndWith('.webp');
    Storage::disk(config('admin.photos.disk'))->assertExists($path);
    expect(getimagesizefromstring(Photo::disk()->get($path))[0])->toBe(PhotoOptimizer::MAX_EDGE);
});

it('保存するときに1年キャッシュさせる指定を付ける', function () {
    expect(PhotoOptimizer::writeOptions())->toBe([
        'visibility' => 'public',
        'CacheControl' => 'public, max-age=31536000, immutable',
        'ContentType' => 'image/webp',
    ]);
});

it('s3（R2）にはキャッシュの指定を付けて保存する', function () {
    config(['admin.photos.disk' => 's3']);
    $disk = Mockery::mock(Filesystem::class);
    $disk->shouldReceive('put')
        ->once()
        ->withArgs(fn (string $path, string $contents, array $options) => str_ends_with($path, '.webp')
            && $options === PhotoOptimizer::writeOptions())
        ->andReturnTrue();
    Storage::set('s3', $disk);

    (new PhotoOptimizer)->store(fakeJpeg(100, 100));
});

it('幅を縮めた写真（-w480・-w960）も一緒に保存し、幅・高さを返す', function () {
    $saved = (new PhotoOptimizer)->storeWithSize(fakeJpeg(3200, 2400));

    expect([$saved['width'], $saved['height']])->toBe([PhotoOptimizer::MAX_EDGE, 1200]);
    foreach ([480 => 360, 960 => 720] as $w => $h) {
        $variant = PhotoOptimizer::variantPath($saved['path'], $w);
        Storage::disk('public')->assertExists($variant);
        $info = getimagesizefromstring(Photo::disk()->get($variant));
        expect([$info['mime'], $info[0], $info[1]])->toBe(['image/webp', $w, $h]);
    }
});

it('元の写真より大きい幅の写真は作らない', function () {
    $saved = (new PhotoOptimizer)->storeWithSize(fakeJpeg(800, 600));

    Storage::disk('public')->assertExists(PhotoOptimizer::variantPath($saved['path'], 480));
    Storage::disk('public')->assertMissing(PhotoOptimizer::variantPath($saved['path'], 960));
    expect(PhotoOptimizer::variantWidthsFor(800))->toBe([480])
        ->and(PhotoOptimizer::variantWidthsFor(480))->toBe([]);
});

it('縮めた写真のパスは .webp を -w{幅}.webp にしたもの', function () {
    expect(PhotoOptimizer::variantPath('photos/abc.webp', 480))->toBe('photos/abc-w480.webp');
});
