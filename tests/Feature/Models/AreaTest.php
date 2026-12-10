<?php

declare(strict_types=1);

use App\Models\Area;
use App\Models\Prefecture;
use Illuminate\Database\UniqueConstraintViolationException;

it('市区町村は市区町村コードの順（コードがないものは最後）', function () {
    Area::factory()->create(['slug' => 'nocode', 'code' => null]);
    Area::factory()->create(['slug' => 'minato', 'code' => '13103']);
    Area::factory()->create(['slug' => 'chiyoda', 'code' => '13101']);

    expect(Area::query()->ordered()->pluck('slug')->all())->toBe(['chiyoda', 'minato', 'nocode']);
});

it('都道府県は都道府県コードの順で、コードが空なら名前から入る', function () {
    $okinawa = Prefecture::factory()->create(['label' => '沖縄県', 'code' => null]);
    $hokkaido = Prefecture::factory()->create(['label' => '北海道', 'code' => null]);

    expect($okinawa->code)->toBe('47')
        ->and($hokkaido->code)->toBe('01')
        ->and(Prefecture::query()->ordered()->pluck('label')->all())->toBe(['北海道', '沖縄県']);
});

it('同じ都道府県の中では slug は重複できない', function () {
    $tokyo = Prefecture::factory()->create();
    Area::factory()->create(['slug' => 'minato', 'prefecture_id' => $tokyo->id]);

    Area::factory()->create(['slug' => 'minato', 'prefecture_id' => $tokyo->id]);
})->throws(UniqueConstraintViolationException::class);

it('都道府県が違えば同じ slug を使える', function () {
    Area::factory()->create(['slug' => 'midori']);
    Area::factory()->create(['slug' => 'midori']);

    expect(Area::where('slug', 'midori')->count())->toBe(2);
});

it('都道府県に属する', function () {
    $tokyo = Prefecture::factory()->create(['slug' => 'tokyo', 'label' => '東京都']);
    $area = Area::factory()->create(['prefecture_id' => $tokyo->id]);

    expect($area->prefecture->is($tokyo))->toBeTrue()
        ->and($tokyo->areas)->toHaveCount(1);
});
