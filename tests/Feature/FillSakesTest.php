<?php

declare(strict_types=1);

use App\Console\Commands\FillSakes;
use App\Models\Area;
use App\Models\Photo;
use App\Models\Prefecture;
use App\Models\Sake;
use App\Models\Shrine;
use App\Support\LocalGovernmentCode;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;

beforeEach(function () {
    Storage::fake('public');
    config(['admin.photos.disk' => 'public']);
    Http::preventStrayRequests();
    Sleep::fake();

    $this->miyagi = Prefecture::factory()->create(['slug' => 'miyagi', 'label' => '宮城県']);
    $shiogama = Area::factory()->for($this->miyagi)->create(['slug' => 'shiogama']);
    $this->shrine = Shrine::factory()->create(['slug' => 'shiogama-jinja', 'area_id' => $shiogama->id]);
    $this->csv = 'storage/framework/testing/sakes.csv';
    @mkdir(dirname(base_path($this->csv)), 0777, true);
});

afterEach(function () {
    @unlink(base_path($this->csv));
});

function writeSakesCsv(string $file, array ...$rows): void
{
    $handle = fopen(base_path($file), 'w');
    fputcsv($handle, FillSakes::COLUMNS, escape: '');
    foreach ($rows as $row) {
        fputcsv($handle, [...array_fill_keys(FillSakes::COLUMNS, ''), ...$row], escape: '');
    }
    fclose($handle);
}

function urakasumi(array $override = []): array
{
    return [...[
        'prefecture' => '宮城県', 'name' => '浦霞', 'brewery' => '佐浦', 'municipality' => '塩竈市',
        'shrine_path' => '/miyagi/shiogama/shiogama-jinja', 'shrine_note' => '御神酒の蔵元',
        'photo_url' => 'https://example.com/urakasumi.jpg', 'photo_caption' => '浦霞の蔵', 'photo_credit' => 'Suikotei',
        'photo_license' => 'CC BY 4.0', 'photo_page' => 'https://example.com/page',
    ], ...$override];
}

function jpeg(): string
{
    ob_start();
    imagejpeg(imagecreatetruecolor(1000, 500));

    return (string) ob_get_clean();
}

it('ゆかりの神社とつないで登録する。写真は --photos のときだけ', function () {
    writeSakesCsv($this->csv, urakasumi());

    $this->artisan('sakes:fill', ['file' => $this->csv])->expectsOutputToContain('入れた: 1件')->assertSuccessful();

    expect(Sake::sole())
        ->prefecture_id->toBe($this->miyagi->id)
        ->brewery->toBe('佐浦')
        ->shrine_id->toBe($this->shrine->id)
        ->and(Photo::count())->toBe(0);
});

it('登録済みのものは上書きせず、2回流しても増えない', function () {
    Sake::factory()->for($this->miyagi)->create(['name' => '浦霞', 'brewery' => '自分で入れた値']);
    writeSakesCsv($this->csv, urakasumi());

    $this->artisan('sakes:fill', ['file' => $this->csv])->expectsOutputToContain('入れた: 0件')->assertSuccessful();

    expect(Sake::sole()->brewery)->toBe('自分で入れた値');
});

it('写真を出典つきで入れ、2回目は取りに行かない', function () {
    Http::fake(['example.com/*' => Http::response(jpeg())]);
    writeSakesCsv($this->csv, urakasumi());

    $this->artisan('sakes:fill', ['file' => $this->csv, '--photos' => true])->expectsOutputToContain('写真を入れた: 1枚')->assertSuccessful();
    $this->artisan('sakes:fill', ['file' => $this->csv, '--photos' => true])->expectsOutputToContain('写真を入れた: 0枚')->assertSuccessful();

    $photo = Photo::sole();
    expect($photo)
        ->credit->toBe('Suikotei')
        ->license->toBe('CC BY 4.0')
        ->source_url->toBe('https://example.com/page')
        ->width->toBe(1000);
    Storage::disk('public')->assertExists($photo->path);
    Http::assertSentCount(1);
});

it('写真が取れなくても地酒は登録し、もう一度流すと写真だけ入る', function () {
    Http::fake(['example.com/*' => Http::sequence()->push('', 429)->push('', 429)->push('', 429)->push(jpeg())]);
    writeSakesCsv($this->csv, urakasumi());

    $this->artisan('sakes:fill', ['file' => $this->csv, '--photos' => true])->expectsOutputToContain('HTTP 429')->assertSuccessful();
    expect(Sake::count())->toBe(1)->and(Photo::count())->toBe(0);

    $this->artisan('sakes:fill', ['file' => $this->csv, '--photos' => true])->assertSuccessful();
    expect(Sake::count())->toBe(1)->and(Photo::count())->toBe(1);
});

it('画像でないものが返ってきたら入れない', function () {
    Http::fake(['example.com/*' => Http::response('<html></html>')]);
    writeSakesCsv($this->csv, urakasumi());

    $this->artisan('sakes:fill', ['file' => $this->csv, '--photos' => true])->expectsOutputToContain('写真を入れられなかった')->assertSuccessful();

    expect(Photo::count())->toBe(0);
});

it('--dry-run では何も変えない', function () {
    writeSakesCsv($this->csv, urakasumi());

    $this->artisan('sakes:fill', ['file' => $this->csv, '--photos' => true, '--dry-run' => true])
        ->expectsOutputToContain('入れる予定: 1件')
        ->assertSuccessful();

    expect(Sake::count())->toBe(0);
});

it('DB にない都道府県は飛ばし、神社が見つからなければ知らせて神社なしで入れる', function () {
    writeSakesCsv(
        $this->csv,
        urakasumi(['shrine_path' => '/miyagi/shiogama/nai']),
        urakasumi(['prefecture' => '長野県', 'name' => '真澄']),
    );

    $this->artisan('sakes:fill', ['file' => $this->csv])
        ->expectsOutputToContain('ゆかりの神社が DB に見つからない')
        ->expectsOutputToContain('都道府県が DB にないので入れなかった: 長野県 真澄')
        ->assertSuccessful();

    expect(Sake::sole()->shrine_id)->toBeNull();
});

it('同梱の CSV は、沖縄を除く46都道府県に1本ずつで、写真には必ず出典がある', function () {
    $handle = fopen(base_path('database/data/sakes.csv'), 'r');
    expect(fgetcsv($handle, escape: ''))->toBe(FillSakes::COLUMNS);
    $rows = [];
    while (($row = fgetcsv($handle, escape: '')) !== false) {
        $rows[] = array_combine(FillSakes::COLUMNS, $row);
    }
    fclose($handle);

    expect(array_column($rows, 'prefecture'))->toBe(array_values(array_diff(array_keys(LocalGovernmentCode::PREFECTURES), ['沖縄県'])));
    foreach ($rows as $row) {
        expect($row['brewery'])->not->toBe('')->and($row['municipality'])->not->toBe('');
        if ($row['photo_url'] !== '') {
            expect($row['photo_credit'])->not->toBe('')
                ->and($row['photo_license'])->toMatch('/^(CC0|CC BY(-SA)? \d\.\d|パブリックドメイン)$/')
                ->and($row['photo_page'])->toStartWith('https://commons.wikimedia.org/');
        }
    }
});
