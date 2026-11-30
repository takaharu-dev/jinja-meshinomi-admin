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

function storeOriginalPhoto(int $width = 3600, int $height = 3600): Photo
{
    $path = UploadedFile::fake()->image('koami.jpg', $width, $height)
        ->store(config('admin.photos.directory'), config('admin.photos.disk'));

    return Shrine::factory()->create()->photos()->create(['path' => $path, 'caption' => '小網神社']);
}

it('WebP になっていない写真を縮めて WebP にし直す。元のファイルは残す', function () {
    $photo = storeOriginalPhoto();
    $old = $photo->path;

    $this->artisan('photos:optimize')->assertSuccessful();

    $photo->refresh();
    expect($photo->path)->toEndWith('.webp')->not->toBe($old)
        ->and($photo->caption)->toBe('小網神社');
    Storage::disk('public')->assertExists($photo->path);
    // 書き出し済みのページが元のファイルを指しているので、まだ消さない
    Storage::disk('public')->assertExists($old);
    expect(getimagesizefromstring(Photo::disk()->get($photo->path))[0])->toBe(PhotoOptimizer::MAX_EDGE);
});

it('--delete-originals を付けると元のファイルを消す', function () {
    $photo = storeOriginalPhoto(800, 600);
    $old = $photo->path;

    $this->artisan('photos:optimize', ['--delete-originals' => true])->assertSuccessful();

    Storage::disk('public')->assertExists($photo->fresh()->path);
    Storage::disk('public')->assertMissing($old);
});

it('WebP の写真はそのままにする', function () {
    $path = (new PhotoOptimizer)->store(UploadedFile::fake()->image('a.jpg', 500, 500)->get());
    $photo = Shrine::factory()->create()->photos()->create(['path' => $path]);

    $this->artisan('photos:optimize')
        ->expectsOutput('変換する写真はありません。')
        ->assertSuccessful();

    expect($photo->fresh()->path)->toBe($path);
});

it('--dry-run では何も変えない', function () {
    $photo = storeOriginalPhoto(800, 600);

    $this->artisan('photos:optimize', ['--dry-run' => true])->assertSuccessful();

    expect($photo->fresh()->path)->toBe($photo->path);
    Storage::disk('public')->assertExists($photo->path);
});

it('ファイルが無い写真は飛ばして失敗を返し、ほかの写真は変換する', function () {
    $missing = Shrine::factory()->create()->photos()->create(['path' => 'photos/missing.jpg']);
    $ok = storeOriginalPhoto(800, 600);

    $this->artisan('photos:optimize')->assertFailed();

    expect($missing->fresh()->path)->toBe('photos/missing.jpg')
        ->and($ok->fresh()->path)->toEndWith('.webp');
});
