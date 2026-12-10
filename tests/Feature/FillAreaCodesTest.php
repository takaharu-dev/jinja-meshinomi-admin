<?php

declare(strict_types=1);

use App\Models\Area;
use App\Models\Prefecture;
use App\Models\Shrine;
use App\Support\Geocoder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * 国土地理院の API の返事を作る。住所検索は「住所 => [経度, 緯度]」、逆ジオコーディングは「緯度 => 市区町村コード」
 *
 * @param  array<string, array{float, float}>  $places
 * @param  array<string, string>  $codes
 */
function fakeGsi(array $places, array $codes): void
{
    Http::fake(function (Request $request) use ($places, $codes) {
        if (str_starts_with($request->url(), Geocoder::REVERSE_ENDPOINT)) {
            $code = $codes[(string) $request['lat']] ?? null;

            return Http::response($code === null ? [] : ['results' => ['muniCd' => $code, 'lv01Nm' => '']]);
        }
        $point = $places[$request['q']] ?? null;

        return Http::response($point === null ? [] : [['geometry' => ['coordinates' => $point, 'type' => 'Point'], 'type' => 'Feature', 'properties' => ['title' => '']]]);
    });
}

it('市区町村コードが空の市区町村に、住所から調べたコードを入れる', function () {
    $tokyo = Prefecture::factory()->create(['label' => '東京都']);
    $minato = Area::factory()->create(['prefecture_id' => $tokyo->id, 'label' => '港区', 'code' => null]);
    $chiyoda = Area::factory()->create(['prefecture_id' => $tokyo->id, 'label' => '千代田区', 'code' => '13101']);
    fakeGsi(['東京都港区' => [139.7454, 35.6581]], ['35.6581' => '13103']);

    $this->artisan('areas:fill-codes')
        ->expectsOutput('東京都港区 → 13103')
        ->expectsOutput('入れた: 1件')
        ->assertSuccessful();

    expect($minato->fresh()->code)->toBe('13103')
        ->and($chiyoda->fresh()->code)->toBe('13101');
});

it('住所で隣の県に当たったら、神社の場所で調べ直す。分からなければ知らせる', function () {
    $kyoto = Prefecture::factory()->create(['label' => '京都府']);
    $kamigyo = Area::factory()->create(['prefecture_id' => $kyoto->id, 'label' => '京都市上京区', 'code' => null]);
    $nowhere = Area::factory()->create(['prefecture_id' => $kyoto->id, 'label' => '謎町', 'code' => null]);
    Shrine::factory()->create(['area_id' => $kamigyo->id, 'latitude' => 35.0216, 'longitude' => 135.7594]);
    fakeGsi(['京都府京都市上京区' => [135.0, 35.5]], ['35.5' => '28201', '35.0216' => '26102']);

    $this->artisan('areas:fill-codes')
        ->expectsOutput('京都府京都市上京区 → 26102')
        ->expectsOutputToContain('京都府謎町')
        ->assertSuccessful();

    expect($kamigyo->fresh()->code)->toBe('26102')
        ->and($nowhere->fresh()->code)->toBeNull();
});

it('ほかの市区町村で使われているコードは入れない。--dry-run なら何も変えない', function () {
    $tokyo = Prefecture::factory()->create(['label' => '東京都']);
    Area::factory()->create(['prefecture_id' => $tokyo->id, 'label' => '港区', 'code' => '13103']);
    $dup = Area::factory()->create(['prefecture_id' => $tokyo->id, 'label' => 'みなと', 'code' => null]);
    $shibuya = Area::factory()->create(['prefecture_id' => $tokyo->id, 'label' => '渋谷区', 'code' => null]);
    fakeGsi(['東京都みなと' => [139.7, 35.6], '東京都渋谷区' => [139.7, 35.66]], ['35.6' => '13103', '35.66' => '13113']);

    $this->artisan('areas:fill-codes', ['--dry-run' => true])
        ->expectsOutput('入れる予定: 1件')
        ->expectsOutputToContain('13103 はほかの市区町村で使われている')
        ->assertSuccessful();

    expect($dup->fresh()->code)->toBeNull()
        ->and($shibuya->fresh()->code)->toBeNull();
});

it('逆ジオコーディングで頭の 0 が落ちても 5 桁にそろえる', function () {
    Http::fake([Geocoder::REVERSE_ENDPOINT.'*' => Http::response(['results' => ['muniCd' => '1101']])]);

    expect(app(Geocoder::class)->municipalityCode(43.06, 141.35))->toBe('01101');
});
