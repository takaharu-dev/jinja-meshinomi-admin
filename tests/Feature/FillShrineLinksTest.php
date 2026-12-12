<?php

declare(strict_types=1);

use App\Models\Area;
use App\Models\Prefecture;
use App\Models\Shrine;

beforeEach(function () {
    $minato = Area::factory()->for(Prefecture::factory()->state(['slug' => 'tokyo']))->create(['slug' => 'minato']);
    $this->atago = Shrine::factory()->create(['slug' => 'atago-jinja', 'area_id' => $minato->id, 'official_url' => null, 'instagram_url' => null]);
    $this->hie = Shrine::factory()->create(['slug' => 'hie-jinja', 'area_id' => $minato->id, 'official_url' => 'https://www.hiejinja.net/', 'instagram_url' => null]);
    $this->csv = 'storage/framework/testing/shrine_links.csv';
    @mkdir(dirname(base_path($this->csv)), 0777, true);
});

afterEach(function () {
    @unlink(base_path($this->csv));
});

function writeLinksCsv(string $file, array $rows): void
{
    $handle = fopen(base_path($file), 'w');
    fputcsv($handle, ['path', 'name', 'official_url', 'instagram_url'], escape: '');
    foreach ($rows as $row) {
        fputcsv($handle, $row, escape: '');
    }
    fclose($handle);
}

it('空の欄にだけ入れ、入っている公式サイトは上書きしない', function () {
    writeLinksCsv($this->csv, [
        ['/tokyo/minato/atago-jinja', '愛宕神社', 'https://www.atago-jinja.com/', 'https://www.instagram.com/atagojinja/'],
        ['/tokyo/minato/hie-jinja', '日枝神社', 'https://example.com/', 'https://www.instagram.com/hiejinja/'],
    ]);

    $this->artisan('shrines:fill-links', ['file' => $this->csv])
        ->expectsOutputToContain('入れた: 2社')
        ->assertSuccessful();

    expect($this->atago->refresh())
        ->official_url->toBe('https://www.atago-jinja.com/')
        ->instagram_url->toBe('https://www.instagram.com/atagojinja/')
        ->and($this->hie->refresh())
        ->official_url->toBe('https://www.hiejinja.net/')
        ->instagram_url->toBe('https://www.instagram.com/hiejinja/');
});

it('--dry-run では何も変えない', function () {
    writeLinksCsv($this->csv, [['/tokyo/minato/atago-jinja', '愛宕神社', 'https://www.atago-jinja.com/', '']]);

    $this->artisan('shrines:fill-links', ['file' => $this->csv, '--dry-run' => true])
        ->expectsOutputToContain('入れる予定: 1社')
        ->assertSuccessful();

    expect($this->atago->refresh()->official_url)->toBeNull();
});

it('DB にない神社と、形のおかしい URL は知らせて飛ばす', function () {
    writeLinksCsv($this->csv, [
        ['/tokyo/minato/nowhere', 'ない神社', 'https://example.com/', ''],
        ['/tokyo/minato/atago-jinja', '愛宕神社', 'javascript:alert(1)', 'https://www.instagram.com/reel/DAbc123/'],
    ]);

    $this->artisan('shrines:fill-links', ['file' => $this->csv])
        ->expectsOutputToContain('入れた: 0社')
        ->expectsOutputToContain('ない神社（/tokyo/minato/nowhere）')
        ->expectsOutputToContain('URL の形がおかしいので入れなかった')
        ->assertSuccessful();

    expect($this->atago->refresh())->official_url->toBeNull()->instagram_url->toBeNull();
});
