<?php

declare(strict_types=1);

use App\Console\Commands\FillShrineFounded;
use App\Models\Area;
use App\Models\Prefecture;
use App\Models\Shrine;

beforeEach(function () {
    $minato = Area::factory()->for(Prefecture::factory()->state(['slug' => 'tokyo']))->create(['slug' => 'minato']);
    $this->atago = Shrine::factory()->create(['slug' => 'atago-jinja', 'area_id' => $minato->id]);
    $this->hie = Shrine::factory()->create(['slug' => 'hie-jinja', 'area_id' => $minato->id, 'founded_label' => '自分で入れた値']);
    $this->csv = 'storage/framework/testing/shrine_founded.csv';
    @mkdir(dirname(base_path($this->csv)), 0777, true);
});

afterEach(function () {
    @unlink(base_path($this->csv));
});

function writeFoundedCsv(string $file, array $rows): void
{
    $handle = fopen(base_path($file), 'w');
    fputcsv($handle, FillShrineFounded::COLUMNS, escape: '');
    foreach ($rows as $row) {
        fputcsv($handle, $row, escape: '');
    }
    fclose($handle);
}

it('創建が空の神社にだけ入れる', function () {
    writeFoundedCsv($this->csv, [
        ['/tokyo/minato/atago-jinja', '愛宕神社', '1603', '慶長8年（1603年）', '徳川家康の命で建てられた。', 'https://example.com/'],
        ['/tokyo/minato/hie-jinja', '日枝神社', '1478', '文明10年（1478年）', '', ''],
    ]);

    $this->artisan('shrines:fill-founded', ['file' => $this->csv])
        ->expectsOutputToContain('入れた: 1社')
        ->assertSuccessful();

    expect($this->atago->refresh())
        ->founded_year->toBe(1603)
        ->founded_label->toBe('慶長8年（1603年）')
        ->founded_note->toBe('徳川家康の命で建てられた。')
        ->and($this->hie->refresh())
        ->founded_year->toBeNull()
        ->founded_label->toBe('自分で入れた値');
});

it('--dry-run では何も変えない', function () {
    writeFoundedCsv($this->csv, [['/tokyo/minato/atago-jinja', '愛宕神社', '1603', '慶長8年（1603年）', '', '']]);

    $this->artisan('shrines:fill-founded', ['file' => $this->csv, '--dry-run' => true])
        ->expectsOutputToContain('入れる予定: 1社')
        ->assertSuccessful();

    expect($this->atago->refresh()->founded_label)->toBeNull();
});

it('DB にない神社と、形のおかしい行は知らせて飛ばす', function () {
    writeFoundedCsv($this->csv, [
        ['/tokyo/minato/nowhere', 'ない神社', '', '神代', '', ''],
        ['/tokyo/minato/atago-jinja', '愛宕神社', '慶長8年', '慶長8年（1603年）', '', ''],
    ]);

    $this->artisan('shrines:fill-founded', ['file' => $this->csv])
        ->expectsOutputToContain('入れた: 0社')
        ->expectsOutputToContain('ない神社（/tokyo/minato/nowhere）')
        ->expectsOutputToContain('形がおかしいので入れなかった')
        ->assertSuccessful();

    expect($this->atago->refresh()->founded_label)->toBeNull();
});
