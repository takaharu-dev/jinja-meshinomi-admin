<?php

declare(strict_types=1);

use App\Models\Photo;
use App\Models\Shrine;
use App\Support\PhotoOptimizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
});

/** 縮めた写真がない、前からある WebP の写真（幅・高さも空） */
function storeOldWebpPhoto(int $width, int $height): Photo
{
    $path = 'photos/old-'.$width.'.webp';
    Photo::disk()->put($path, (new PhotoOptimizer)->toWebp(UploadedFile::fake()->image('a.jpg', $width, $height)->get()));

    $photo = Shrine::factory()->create()->photos()->create(['path' => $path]);
    $photo->forceFill(['width' => null, 'height' => null])->saveQuietly();

    return $photo;
}

it('前からある写真に縮めた写真を足し、幅・高さを入れる', function () {
    $photo = storeOldWebpPhoto(1600, 1200);

    $this->artisan('photos:variants')->assertSuccessful();

    $photo->refresh();
    expect([$photo->width, $photo->height])->toBe([1600, 1200]);
    Storage::disk('public')->assertExists('photos/old-1600-w480.webp');
    Storage::disk('public')->assertExists('photos/old-1600-w960.webp');
});

it('幅・高さが入っている写真はそのままにする（--force で作り直す）', function () {
    $photo = storeOldWebpPhoto(1000, 500);
    $photo->forceFill(['width' => 1000, 'height' => 500])->saveQuietly();

    $this->artisan('photos:variants')
        ->expectsOutput('縮めた写真を作る写真はありません。')
        ->assertSuccessful();
    Storage::disk('public')->assertMissing('photos/old-1000-w480.webp');

    $this->artisan('photos:variants', ['--force' => true])->assertSuccessful();
    Storage::disk('public')->assertExists('photos/old-1000-w480.webp');
});

it('--dry-run では何も変えない', function () {
    $photo = storeOldWebpPhoto(1600, 1200);

    $this->artisan('photos:variants', ['--dry-run' => true])->assertSuccessful();

    expect($photo->fresh()->width)->toBeNull();
    Storage::disk('public')->assertMissing('photos/old-1600-w480.webp');
});

it('写真を登録すると、ファイルから幅・高さを入れる', function () {
    $path = (new PhotoOptimizer)->store(UploadedFile::fake()->image('a.jpg', 1200, 900)->get());

    $photo = Shrine::factory()->create()->photos()->create(['path' => $path]);

    expect([$photo->width, $photo->height])->toBe([1200, 900]);
});

it('写真を消すと、縮めた写真も消す', function () {
    $saved = (new PhotoOptimizer)->storeWithSize(UploadedFile::fake()->image('a.jpg', 2000, 1500)->get());
    $photo = Shrine::factory()->create()->photos()->create($saved);

    $photo->delete();

    Storage::disk('public')->assertMissing($saved['path']);
    Storage::disk('public')->assertMissing(PhotoOptimizer::variantPath($saved['path'], 480));
    Storage::disk('public')->assertMissing(PhotoOptimizer::variantPath($saved['path'], 960));
});
