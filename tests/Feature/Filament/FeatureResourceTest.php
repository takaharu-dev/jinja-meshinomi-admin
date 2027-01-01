<?php

declare(strict_types=1);

use App\Filament\Resources\Features\Pages\CreateFeature;
use App\Filament\Resources\Features\Pages\EditFeature;
use App\Filament\Resources\Features\Pages\ListFeatures;
use App\Filament\Resources\Features\Tables\FeaturesTable;
use App\Models\Area;
use App\Models\Feature;
use App\Models\Shrine;
use App\Models\User;
use App\Models\Worry;
use Filament\Forms\Components\Repeater;
use Illuminate\Database\QueryException;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

/**
 * @return array<string, mixed>
 */
function validFeatureInput(array $overrides = []): array
{
    return [
        'title' => '仕事でモヤモヤした日に行きたい神社%d選',
        'is_numbered' => true,
        'slug' => 'career',
        'summary' => '出世・仕事運の神社と、帰りに寄りたいお店',
        'lead' => "仕事でモヤモヤした日は、神社へ。\n\n参拝のあとは一杯。",
        'conditions' => ['worry' => null, 'area' => null, 'k' => [], 'q' => ''],
        'sort_order' => 0,
        'is_published' => false,
        ...$overrides,
    ];
}

it('一覧に並び順で表示され、条件が読める形で出る', function () {
    $second = Feature::factory()->create(['sort_order' => 2, 'conditions' => ['k' => ['solo']]]);
    $first = Feature::factory()->create(['sort_order' => 1, 'conditions' => ['q' => '神楽坂']]);

    Livewire::test(ListFeatures::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$first, $second], inOrder: true)
        ->assertTableColumnStateSet('conditions', 'キーワード「神楽坂」', $first)
        ->assertTableColumnStateSet('conditions', 'こだわり 一人でも入りやすいお店', $second);
});

it('条件を選んで特集を作れ、空の条件は保存されない', function () {
    $worry = Worry::factory()->create(['slug' => 'career']);
    Area::factory()->create(['slug' => 'minato']);

    Livewire::test(CreateFeature::class)
        ->fillForm(validFeatureInput([
            'conditions' => ['worry' => $worry->slug, 'area' => null, 'k' => ['solo', 'sake'], 'q' => '  '],
        ]))
        ->call('create')
        ->assertHasNoFormErrors();

    $feature = Feature::firstWhere('slug', 'career');
    // MySQL の JSON はキーの順番を保たないので、中身だけを比べる
    expect($feature->conditions)->toEqual(['worry' => 'career', 'k' => ['sake', 'solo']])
        ->and($feature->displayTitle(4))->toBe('仕事でモヤモヤした日に行きたい神社4選');
});

it('件数を入れるのにタイトルに %d がなければエラー', function () {
    Livewire::test(CreateFeature::class)
        ->fillForm(validFeatureInput(['title' => '仕事でモヤモヤした日に行きたい神社']))
        ->call('create')
        ->assertHasFormErrors(['title']);

    expect(Feature::count())->toBe(0);
});

it('件数を入れないなら %d はなくてよい', function () {
    Livewire::test(CreateFeature::class)
        ->fillForm(validFeatureInput(['title' => '一人で行ける神社と一杯', 'is_numbered' => false]))
        ->call('create')
        ->assertHasNoFormErrors();
});

it('編集画面に今の条件が出て、直して保存できる', function () {
    Area::factory()->create(['slug' => 'minato']);
    $feature = Feature::factory()->create(['conditions' => ['q' => '神楽坂', 'k' => ['solo']]]);

    $component = Livewire::test(EditFeature::class, ['record' => $feature->getRouteKey()])
        ->assertOk()
        ->assertSchemaStateSet(['conditions.q' => '神楽坂', 'conditions.k' => ['solo']]);

    $component
        ->fillForm(['conditions' => ['worry' => null, 'area' => 'minato', 'k' => [], 'q' => '']])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($feature->fresh()->conditions)->toBe(['area' => 'minato']);
});

it('条件の正規化は、知らないこだわりを捨てる', function () {
    expect(Feature::normalizeConditions(['k' => ['solo', 'unknown'], 'q' => 'x', 'extra' => 'y']))
        ->toBe(['k' => ['solo'], 'q' => 'x']);
});

it('条件がないときは「すべての神社」と出す', function () {
    expect(FeaturesTable::describeConditions([]))->toBe('条件なし（すべての神社）');
});

describe('手で選ぶ特集', function () {
    it('神社を選び、神社ごとの文章と順番をつけて作れる', function () {
        $oiwa = Shrine::factory()->create(['name' => '御岩神社', 'is_published' => true]);
        $haruna = Shrine::factory()->create(['name' => '榛名神社', 'is_published' => true]);

        $undo = Repeater::fake();
        Livewire::test(CreateFeature::class)
            ->fillForm(['is_curated' => 1])
            ->fillForm([
                'title' => '登山みたいに行く神社', 'is_numbered' => false, 'slug' => 'tozan', 'summary' => 's', 'lead' => 'l',
                'is_curated' => 1, 'closing' => '締め', 'sort_order' => 0,
                'items' => [
                    ['shrine_id' => $haruna->id, 'heading' => '登って、登って、その先に', 'body' => "一段落目\n\n二段落目", 'difficulty' => 3],
                    ['shrine_id' => $oiwa->id, 'heading' => null, 'body' => null, 'difficulty' => null],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();
        $undo();

        $feature = Feature::firstWhere('slug', 'tozan');
        expect($feature->is_curated)->toBeTrue()
            ->and($feature->closing)->toBe('締め')
            ->and($feature->items->pluck('shrine_id')->all())->toBe([$haruna->id, $oiwa->id])
            ->and($feature->items[0]->difficulty)->toBe(3)
            ->and($feature->items[1]->difficulty)->toBeNull();
    });

    it('神社を1社も選ばないとエラー', function () {
        $undo = Repeater::fake();
        Livewire::test(CreateFeature::class)
            ->fillForm(['is_curated' => 1])
            ->fillForm(validFeatureInput(['is_curated' => 1, 'items' => []]))
            ->call('create')
            ->assertHasFormErrors(['items']);
        $undo();
    });

    it('並べ方を手で選ぶに変えても元の条件は残り、条件に戻しても選んだ神社は残る', function () {
        $shrine = Shrine::factory()->create();
        $feature = Feature::factory()->create(['conditions' => ['q' => '神楽坂']]);

        $undo = Repeater::fake();
        Livewire::test(EditFeature::class, ['record' => $feature->getRouteKey()])
            ->fillForm(['is_curated' => 1])
            ->fillForm(['items' => [['shrine_id' => $shrine->id]]])
            ->call('save')
            ->assertHasNoFormErrors();
        expect($feature->fresh()->conditions)->toBe(['q' => '神楽坂'])
            ->and($feature->items()->count())->toBe(1);

        Livewire::test(EditFeature::class, ['record' => $feature->getRouteKey()])
            ->fillForm(['is_curated' => 0])
            ->call('save')
            ->assertHasNoFormErrors();
        $undo();
        expect($feature->fresh()->is_curated)->toBeFalse()
            ->and($feature->fresh()->conditions)->toBe(['q' => '神楽坂'])
            ->and($feature->items()->count())->toBe(1);
    });

    it('一覧に選んだ神社の数が出て、編集画面で記事を確認できる', function () {
        $feature = Feature::factory()->create(['is_curated' => true, 'conditions' => []]);
        $feature->items()->create(['shrine_id' => Shrine::factory()->create(['name' => '御岩神社', 'is_published' => false])->id, 'heading' => '自然界の中へ', 'body' => '絶妙に暗い。', 'difficulty' => 2]);

        Livewire::test(ListFeatures::class)->assertTableColumnStateSet('conditions', '手で選ぶ（1社）', $feature);
        Livewire::test(EditFeature::class, ['record' => $feature->getRouteKey()])
            ->mountAction('preview')
            ->assertMountedActionModalSee(['御岩神社', '自然界の中へ', '絶妙に暗い。', '非公開の神社なので']);
    });

    it('特集で使っている神社は削除できない', function () {
        $shrine = Shrine::factory()->create();
        Feature::factory()->create()->items()->create(['shrine_id' => $shrine->id]);

        expect(fn () => $shrine->delete())->toThrow(QueryException::class);
    });
});
