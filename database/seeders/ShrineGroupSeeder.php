<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ShrineGroup;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * よく使うくくり。説明は管理画面で書く。
 * すでに本番の DB があるときは `artisan db:seed --class=ShrineGroupSeeder --force` で入れる。
 * スラッグで探して更新するので、何度実行してもよい（管理画面で書いた説明は消さない）。
 */
class ShrineGroupSeeder extends Seeder
{
    use WithoutModelEvents;

    /** @var list<array{slug: string, name: string}> */
    private const array GROUPS = [
        ['slug' => 'tokyo-jissha', 'name' => '東京十社'],
        ['slug' => 'jingu', 'name' => '神宮'],
        ['slug' => 'taisha', 'name' => '大社'],
        ['slug' => 'toshogu', 'name' => '東照宮'],
        ['slug' => 'tenmangu', 'name' => '天満宮'],
    ];

    public function run(): void
    {
        foreach (self::GROUPS as $i => $group) {
            ShrineGroup::query()->updateOrCreate(
                ['slug' => $group['slug']],
                ['name' => $group['name'], 'sort_order' => $i],
            );
        }
    }
}
