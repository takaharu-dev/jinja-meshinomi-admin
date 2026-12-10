<?php

declare(strict_types=1);

use App\Models\Shrine;
use App\Support\Geocoder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * 国土地理院の住所検索 API の返事（GeoJSON の Feature の配列。座標は [経度, 緯度]）
 *
 * @return list<array<string, mixed>>
 */
function gsiResponse(float $longitude, float $latitude): array
{
    return [['geometry' => ['coordinates' => [$longitude, $latitude], 'type' => 'Point'], 'type' => 'Feature', 'properties' => ['title' => '']]];
}

describe('Geocoder', function () {
    it('住所から緯度・経度を返す', function () {
        Http::fake([Geocoder::ENDPOINT.'*' => Http::response(gsiResponse(139.7485432, 35.6649183))]);

        expect(app(Geocoder::class)->locate('東京都港区愛宕1-5-3'))
            ->toBe(['latitude' => 35.664918, 'longitude' => 139.748543]);
    });

    it('見つからない・API がエラー・住所が空なら null', function () {
        Http::fake([Geocoder::ENDPOINT.'*' => Http::sequence()
            ->push([])
            ->push('error', 500)->push('error', 500)->push('error', 500)]);

        expect(app(Geocoder::class)->locate('どこにもない住所'))->toBeNull()
            ->and(app(Geocoder::class)->locate('東京都港区愛宕1-5-3'))->toBeNull()
            ->and(app(Geocoder::class)->locate('  '))->toBeNull();
    });
});

describe('shrines:geocode', function () {
    beforeEach(function () {
        Http::fake(function (Request $request) {
            return match ($request['q']) {
                '東京都港区愛宕1-5-3' => Http::response(gsiResponse(139.748543, 35.664918)),
                '東京都千代田区永田町2-10-5' => Http::response(gsiResponse(139.739726, 35.674952)),
                default => Http::response([]),
            };
        });
    });

    it('緯度・経度が空の神社にだけ入れる', function () {
        $atago = Shrine::factory()->create(['name' => '愛宕神社', 'address' => '東京都港区愛宕1-5-3']);
        $hie = Shrine::factory()->create(['address' => '東京都千代田区永田町2-10-5', 'latitude' => 1.5, 'longitude' => 2.5]);
        $unknown = Shrine::factory()->create(['name' => '謎神社', 'address' => 'どこにもない住所']);

        $this->artisan('shrines:geocode')
            ->expectsOutput('愛宕神社 → 35.664918, 139.748543')
            ->expectsOutput('入れた: 1件')
            ->expectsOutputToContain('謎神社（どこにもない住所）')
            ->assertSuccessful();

        expect($atago->fresh()->latitude)->toBe(35.664918)
            ->and($atago->fresh()->longitude)->toBe(139.748543)
            ->and($hie->fresh()->latitude)->toBe(1.5)
            ->and($unknown->fresh()->hasLocation())->toBeFalse();
    });

    it('--all なら入っている神社も調べ直す', function () {
        $hie = Shrine::factory()->create(['address' => '東京都千代田区永田町2-10-5', 'latitude' => 1.5, 'longitude' => 2.5]);

        $this->artisan('shrines:geocode', ['--all' => true])->assertSuccessful();

        expect($hie->fresh()->latitude)->toBe(35.674952);
    });

    it('--dry-run なら何も変えない', function () {
        $atago = Shrine::factory()->create(['address' => '東京都港区愛宕1-5-3']);

        $this->artisan('shrines:geocode', ['--dry-run' => true])
            ->expectsOutput('入れる予定: 1件')
            ->assertSuccessful();

        expect($atago->fresh()->hasLocation())->toBeFalse();
    });
});
