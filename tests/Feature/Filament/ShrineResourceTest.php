<?php

declare(strict_types=1);

use App\Filament\Resources\Shrines\Pages\CreateShrine;
use App\Filament\Resources\Shrines\Pages\EditShrine;
use App\Filament\Resources\Shrines\Pages\ListShrines;
use App\Filament\Resources\Shrines\RelationManagers\ShopsRelationManager;
use App\Filament\Resources\Shrines\RelationManagers\StationsRelationManager;
use App\Filament\Resources\Shrines\RelationManagers\WorriesRelationManager;
use App\Models\Area;
use App\Models\Prefecture;
use App\Models\Shop;
use App\Models\Shrine;
use App\Models\Station;
use App\Models\User;
use App\Models\VisitLog;
use App\Models\Worry;
use App\Support\Geocoder;
use Filament\Actions\AttachAction;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DetachAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

/**
 * @return array<string, mixed>
 */
function validShrineInput(array $overrides = []): array
{
    return [
        'name' => '愛宕神社',
        'kana' => 'あたごじんじゃ',
        'slug' => 'atago',
        'area_id' => Area::factory()->create()->id,
        'address' => '東京都港区愛宕1-5-3',
        'catch' => '86段の「出世の石段」を登りきる',
        'benefit' => '出世・仕事運',
        'highlight' => '',
        'after_visit' => '境内の茶屋で抹茶わらび餅',
        'popularity' => 10,
        'has_goshuin' => true,
        'is_published' => false,
        ...$overrides,
    ];
}

describe('一覧', function () {
    it('神社が表示され、名前と読みがなで検索できる', function () {
        $atago = Shrine::factory()->create(['name' => '愛宕神社', 'kana' => 'あたごじんじゃ']);
        $hie = Shrine::factory()->create(['name' => '日枝神社', 'kana' => 'ひえじんじゃ']);

        Livewire::test(ListShrines::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$atago, $hie])
            ->searchTable('あたご')
            ->assertCanSeeTableRecords([$atago])
            ->assertCanNotSeeTableRecords([$hie]);
    });

    it('悩み・エリア・公開状態で絞り込める', function () {
        $career = Worry::factory()->create();
        $minato = Area::factory()->create();
        $published = Shrine::factory()->published()->create(['area_id' => $minato->id]);
        $published->worries()->attach($career, ['is_primary' => true]);
        $draft = Shrine::factory()->create();

        Livewire::test(ListShrines::class)
            ->filterTable('worries', $career->id)
            ->assertCanSeeTableRecords([$published])
            ->assertCanNotSeeTableRecords([$draft])
            ->resetTableFilters()
            ->filterTable('area_id', $minato->id)
            ->assertCanSeeTableRecords([$published])
            ->assertCanNotSeeTableRecords([$draft])
            ->resetTableFilters()
            ->filterTable('is_published', false)
            ->assertCanSeeTableRecords([$draft])
            ->assertCanNotSeeTableRecords([$published]);
    });

    it('一覧から公開・非公開を切り替えられる', function () {
        $shrine = Shrine::factory()->create();

        Livewire::test(ListShrines::class)
            ->call('updateTableColumnState', 'is_published', (string) $shrine->getKey(), true);

        expect($shrine->fresh()->is_published)->toBeTrue();
    });

    it('参拝記録がある神社は消せず、通知で理由を出す', function () {
        $log = VisitLog::factory()->create();

        Livewire::test(ListShrines::class)
            ->callTableAction(DeleteAction::class, $log->shrine)
            ->assertNotified('ほかのデータで使われているため、削除できません');

        expect(Shrine::find($log->shrine_id))->not->toBeNull();
    });
});

describe('作成・編集', function () {
    it('神社を作れる。見どころが空なら null になる', function () {
        Livewire::test(CreateShrine::class)
            ->fillForm(validShrineInput())
            ->call('create')
            ->assertHasNoFormErrors();

        $shrine = Shrine::firstWhere('slug', 'atago');
        expect($shrine->name)->toBe('愛宕神社')
            ->and($shrine->has_goshuin)->toBeTrue()
            ->and($shrine->highlight)->toBeNull();
    });

    it('地酒の情報も一緒に保存できる', function () {
        Livewire::test(CreateShrine::class)
            ->fillForm(validShrineInput(['sake' => ['has_omiki' => true, 'recommended_brand' => '澤乃井']]))
            ->call('create')
            ->assertHasNoFormErrors();

        $sake = Shrine::firstWhere('slug', 'atago')->sake;
        expect($sake->has_omiki)->toBeTrue()
            ->and($sake->recommended_brand)->toBe('澤乃井');
    });

    it('入力内容を検証する', function (array $input, array $errors) {
        $chiyoda = Area::factory()->create(['slug' => 'chiyoda']);
        Shrine::factory()->create(['slug' => 'hie', 'area_id' => $chiyoda->id]);
        // データセットではエリアをスラッグで書く（作る前は id が分からないため）
        if (($input['area_id'] ?? null) === 'chiyoda') {
            $input['area_id'] = $chiyoda->id;
        }

        Livewire::test(CreateShrine::class)
            ->fillForm(validShrineInput($input))
            ->call('create')
            ->assertHasFormErrors($errors);
    })->with([
        '同じエリアでスラッグが重複' => [['slug' => 'hie', 'area_id' => 'chiyoda'], ['slug' => 'unique']],
        'スラッグに大文字' => [['slug' => 'Atago'], ['slug' => 'regex']],
        '名前が空' => [['name' => ''], ['name' => 'required']],
        'エリアが空' => [['area_id' => null], ['area_id' => 'required']],
        '人気度がマイナス' => [['popularity' => -1], ['popularity' => 'min']],
        '公式サイトが URL でない' => [['official_url' => 'atago-jinja.com'], ['official_url' => 'url']],
        '公式サイトが http(s) でない' => [['official_url' => 'ftp://atago-jinja.com/'], ['official_url' => 'starts_with']],
        '公式Instagram が URL でない' => [['instagram_url' => 'instagram.com/atagojinja/'], ['instagram_url' => 'url']],
        '公式Instagram が Instagram でない' => [['instagram_url' => 'https://x.com/atagojinja'], ['instagram_url' => 'regex']],
        '公式Instagram がアカウントでなくリール' => [['instagram_url' => 'https://www.instagram.com/reel/DAbc123/'], ['instagram_url' => 'regex']],
        'リールがアカウントの URL' => [['reel_url' => 'https://www.instagram.com/jinja_meshinomi/'], ['reel_url' => 'regex']],
        'リールが Instagram でない' => [['reel_url' => 'https://www.tiktok.com/@x/video/123'], ['reel_url' => 'regex']],
        '並び順の西暦だけで創建年が空' => [['founded_year' => 768, 'founded_label' => ''], ['founded_label' => 'required_with']],
        '並び順の西暦が範囲外' => [['founded_year' => -800, 'founded_label' => '不詳'], ['founded_year' => 'min']],
        '緯度だけ入っている' => [['latitude' => '35.664918', 'longitude' => ''], ['longitude' => 'required_with']],
        '緯度が範囲外' => [['latitude' => '91', 'longitude' => '139.748543'], ['latitude' => 'max']],
    ]);

    it('公式サイトの URL を保存できる。空なら null になる', function () {
        Livewire::test(CreateShrine::class)
            ->fillForm(validShrineInput(['official_url' => 'https://www.atago-jinja.com/']))
            ->call('create')
            ->assertHasNoFormErrors();
        expect(Shrine::firstWhere('slug', 'atago')->official_url)->toBe('https://www.atago-jinja.com/');

        Livewire::test(CreateShrine::class)
            ->fillForm(validShrineInput(['slug' => 'hie', 'official_url' => '']))
            ->call('create')
            ->assertHasNoFormErrors();
        expect(Shrine::firstWhere('slug', 'hie')->official_url)->toBeNull();
    });

    it('公式Instagram の URL を保存できる。空なら null になる', function (string $url) {
        Livewire::test(CreateShrine::class)
            ->fillForm(validShrineInput(['instagram_url' => $url]))
            ->call('create')
            ->assertHasNoFormErrors();
        expect(Shrine::firstWhere('slug', 'atago')->instagram_url)->toBe($url);

        Livewire::test(CreateShrine::class)
            ->fillForm(validShrineInput(['slug' => 'hie', 'instagram_url' => '']))
            ->call('create')
            ->assertHasNoFormErrors();
        expect(Shrine::firstWhere('slug', 'hie')->instagram_url)->toBeNull();
    })->with([
        'アカウント' => 'https://www.instagram.com/atagojinja/',
        'www なし・末尾のスラッシュなし' => 'https://instagram.com/meijijingu_official',
        '共有リンク（?igsh= 付き）' => 'https://www.instagram.com/atago.jinja?igsh=MWx0dGJ6',
    ]);

    it('リールの URL を保存できる。空なら null になる', function (string $url) {
        Livewire::test(CreateShrine::class)
            ->fillForm(validShrineInput(['reel_url' => $url]))
            ->call('create')
            ->assertHasNoFormErrors();
        expect(Shrine::firstWhere('slug', 'atago')->reel_url)->toBe($url);

        Livewire::test(CreateShrine::class)
            ->fillForm(validShrineInput(['slug' => 'hie', 'reel_url' => '']))
            ->call('create')
            ->assertHasNoFormErrors();
        expect(Shrine::firstWhere('slug', 'hie')->reel_url)->toBeNull();
    })->with([
        'リール' => 'https://www.instagram.com/reel/DAbCdEfGh12/',
        '共有リンク（?igsh= 付き）' => 'https://www.instagram.com/reel/DAbCdEfGh12/?igsh=MWx0dGJ6',
        '投稿' => 'https://instagram.com/p/DAbCdEfGh12',
        'アカウント名つき' => 'https://www.instagram.com/jinja_meshinomi/reel/DAbCdEfGh12/',
    ]);

    it('創建を保存できる。紀元前はマイナス、神代なら西暦は空でよい', function () {
        Livewire::test(CreateShrine::class)
            ->fillForm(validShrineInput(['founded_year' => -91, 'founded_label' => '崇神天皇7年（社伝）', 'founded_note' => '剣を祀ったのが始まり。']))
            ->call('create')
            ->assertHasNoFormErrors();
        expect(Shrine::firstWhere('slug', 'atago'))
            ->founded_year->toBe(-91)
            ->founded_label->toBe('崇神天皇7年（社伝）')
            ->founded_note->toBe('剣を祀ったのが始まり。');

        Livewire::test(CreateShrine::class)
            ->fillForm(validShrineInput(['slug' => 'hie', 'founded_year' => '', 'founded_label' => '神代']))
            ->call('create')
            ->assertHasNoFormErrors();
        expect(Shrine::firstWhere('slug', 'hie'))->founded_year->toBeNull()->founded_label->toBe('神代');
    });

    it('緯度・経度を保存できる。空なら null になる', function () {
        Livewire::test(CreateShrine::class)
            ->fillForm(validShrineInput(['latitude' => '35.664918', 'longitude' => '139.748543']))
            ->call('create')
            ->assertHasNoFormErrors();
        $atago = Shrine::firstWhere('slug', 'atago');
        expect($atago->latitude)->toBe(35.664918)
            ->and($atago->longitude)->toBe(139.748543)
            ->and($atago->hasLocation())->toBeTrue();

        Livewire::test(CreateShrine::class)
            ->fillForm(validShrineInput(['slug' => 'hie', 'latitude' => '', 'longitude' => '']))
            ->call('create')
            ->assertHasNoFormErrors();
        expect(Shrine::firstWhere('slug', 'hie')->hasLocation())->toBeFalse();
    });

    it('「住所から取得」で住所から緯度・経度を入れられる', function () {
        Http::fake([Geocoder::ENDPOINT.'*' => Http::response([
            ['geometry' => ['coordinates' => [139.748543, 35.664918], 'type' => 'Point'], 'type' => 'Feature', 'properties' => ['title' => '東京都港区愛宕一丁目']],
        ])]);

        Livewire::test(CreateShrine::class)
            ->fillForm(['address' => '東京都港区愛宕1-5-3'])
            ->callAction(TestAction::make('locateFromAddress')->schemaComponent('latitude'))
            ->assertSchemaStateSet(['latitude' => 35.664918, 'longitude' => 139.748543])
            ->assertNotified('緯度・経度を入れました（保存すると反映されます）');

        Http::assertSent(fn ($request) => $request['q'] === '東京都港区愛宕1-5-3');
    });

    it('「住所から取得」で見つからなければ、入力欄は変えずに知らせる', function () {
        Http::fake([Geocoder::ENDPOINT.'*' => Http::response([])]);

        Livewire::test(CreateShrine::class)
            ->fillForm(['address' => 'どこにもない住所', 'latitude' => null, 'longitude' => null])
            ->callAction(TestAction::make('locateFromAddress')->schemaComponent('latitude'))
            ->assertSchemaStateSet(['latitude' => null, 'longitude' => null])
            ->assertNotified('住所から見つかりませんでした');
    });

    it('エリアが違えば同じスラッグで作れる', function () {
        Shrine::factory()->create(['slug' => 'hikawa-jinja']);

        Livewire::test(CreateShrine::class)
            ->fillForm(validShrineInput(['slug' => 'hikawa-jinja']))
            ->call('create')
            ->assertHasNoFormErrors();

        expect(Shrine::where('slug', 'hikawa-jinja')->count())->toBe(2);
    });

    it('一覧のエリアは、都道府県名が上・市区町村名が下', function () {
        $kyoto = Prefecture::factory()->create(['slug' => 'kyoto', 'label' => '京都府']);
        Shrine::factory()->create([
            'area_id' => Area::factory()->create(['slug' => 'kyoto-kamigyo', 'label' => '京都市上京区', 'prefecture_id' => $kyoto->id])->id,
        ]);

        Livewire::test(ListShrines::class)
            ->assertSeeInOrder(['京都府', '京都市上京区']);
    });

    it('一覧の URL の列は、本体のページへのリンク', function () {
        $tokyo = Prefecture::factory()->create(['slug' => 'tokyo']);
        Shrine::factory()->create([
            'slug' => 'atago-jinja',
            'area_id' => Area::factory()->create(['slug' => 'minato', 'prefecture_id' => $tokyo->id])->id,
        ]);

        Livewire::test(ListShrines::class)
            ->assertSeeHtml('href="https://jinja-meshinomi.com/tokyo/minato/atago-jinja"')
            ->assertSee('https://jinja-meshinomi.com/tokyo/minato/atago-jinja');
    });

    it('編集画面に公開したときの URL が出る', function () {
        $tokyo = Prefecture::factory()->create(['slug' => 'tokyo']);
        $shrine = Shrine::factory()->create([
            'slug' => 'atago-jinja',
            'area_id' => Area::factory()->create(['slug' => 'minato', 'prefecture_id' => $tokyo->id])->id,
        ]);

        Livewire::test(EditShrine::class, ['record' => $shrine->getRouteKey()])
            ->assertSeeHtml('href="https://jinja-meshinomi.com/tokyo/minato/atago-jinja"')
            ->assertSee('https://jinja-meshinomi.com/tokyo/minato/atago-jinja');
    });

    it('公開したときの URL のドメインは設定で変えられ、非公開なら開けないことを書き添える', function () {
        config(['admin.site_url' => 'https://staging.example.test']);
        $tokyo = Prefecture::factory()->create(['slug' => 'tokyo']);
        $shrine = Shrine::factory()->create([
            'slug' => 'atago-jinja',
            'is_published' => false,
            'area_id' => Area::factory()->create(['slug' => 'minato', 'prefecture_id' => $tokyo->id])->id,
        ]);

        Livewire::test(EditShrine::class, ['record' => $shrine->getRouteKey()])
            ->assertSeeHtml('href="https://staging.example.test/tokyo/minato/atago-jinja"')
            ->assertSee('非公開なので、公開するまでは開いても見つかりません');
    });

    it('編集画面を開いて保存できる', function () {
        $shrine = Shrine::factory()->create();

        Livewire::test(EditShrine::class, ['record' => $shrine->getRouteKey()])
            ->assertOk()
            ->fillForm(['catch' => '新しいキャッチコピー'])
            ->call('save')
            ->assertHasNoFormErrors();

        expect($shrine->fresh()->catch)->toBe('新しいキャッチコピー');
    });
});

describe('悩みの紐づけ', function () {
    it('最初に追加した悩みは自動でメインになる', function () {
        $shrine = Shrine::factory()->create();
        $worry = Worry::factory()->create();

        Livewire::test(WorriesRelationManager::class, ['ownerRecord' => $shrine, 'pageClass' => EditShrine::class])
            ->callAction(TestAction::make(AttachAction::class)->table(), ['recordId' => $worry->id])
            ->assertHasNoFormErrors();

        expect($shrine->fresh()->primaryWorry()?->is($worry))->toBeTrue();
    });

    it('2つ目以降は、指定したときだけメインが切り替わる', function () {
        $shrine = Shrine::factory()->create();
        $first = Worry::factory()->create();
        $second = Worry::factory()->create();
        $third = Worry::factory()->create();
        $shrine->setPrimaryWorry($first);

        $component = Livewire::test(WorriesRelationManager::class, ['ownerRecord' => $shrine, 'pageClass' => EditShrine::class]);
        $component->callAction(TestAction::make(AttachAction::class)->table(), ['recordId' => $second->id]);
        expect($shrine->fresh()->primaryWorry()?->is($first))->toBeTrue();

        $component->callAction(TestAction::make(AttachAction::class)->table(), ['recordId' => $third->id, 'make_primary' => true]);
        expect($shrine->fresh()->primaryWorry()?->is($third))->toBeTrue()
            ->and($shrine->fresh()->worries)->toHaveCount(3);
    });

    it('一覧の「メインにする」で切り替えられる', function () {
        $shrine = Shrine::factory()->create();
        $first = Worry::factory()->create();
        $second = Worry::factory()->create();
        $shrine->setPrimaryWorry($first);
        $shrine->worries()->attach($second);

        Livewire::test(WorriesRelationManager::class, ['ownerRecord' => $shrine, 'pageClass' => EditShrine::class])
            ->callAction(TestAction::make('makePrimary')->table($second));

        expect($shrine->fresh()->primaryWorry()?->is($second))->toBeTrue();
    });

    it('悩みを外せる', function () {
        $shrine = Shrine::factory()->create();
        $worry = Worry::factory()->create();
        $shrine->setPrimaryWorry($worry);

        Livewire::test(WorriesRelationManager::class, ['ownerRecord' => $shrine, 'pageClass' => EditShrine::class])
            ->callAction(TestAction::make(DetachAction::class)->table($worry));

        expect($shrine->fresh()->worries)->toBeEmpty();
    });
});

describe('最寄り駅の紐づけ', function () {
    it('徒歩分数つきで駅を追加でき、最初の駅は最寄りになる', function () {
        $shrine = Shrine::factory()->create();
        $station = Station::factory()->create();

        Livewire::test(StationsRelationManager::class, ['ownerRecord' => $shrine, 'pageClass' => EditShrine::class])
            ->callAction(TestAction::make(AttachAction::class)->table(), ['recordId' => $station->id, 'walk_minutes' => 5])
            ->assertHasNoFormErrors();

        $shrine = $shrine->fresh();
        expect($shrine->nearestStation()?->is($station))->toBeTrue()
            ->and($shrine->isNearStation())->toBeTrue();
    });

    it('「最寄りにする」で切り替えられ、最寄りは1つだけ', function () {
        $shrine = Shrine::factory()->create();
        $a = Station::factory()->create();
        $b = Station::factory()->create();
        $shrine->setNearestStation($a, 3);
        $shrine->stations()->attach($b, ['walk_minutes' => 8]);

        Livewire::test(StationsRelationManager::class, ['ownerRecord' => $shrine, 'pageClass' => EditShrine::class])
            ->callAction(TestAction::make('makeNearest')->table($b));

        $shrine = $shrine->fresh();
        expect($shrine->nearestStation()?->is($b))->toBeTrue()
            ->and($shrine->stations->filter(fn (Station $s) => $s->pivot->is_nearest))->toHaveCount(1)
            ->and($shrine->isNearStation())->toBeFalse();
    });

    it('徒歩分数を直せる', function () {
        $shrine = Shrine::factory()->create();
        $station = Station::factory()->create();
        $shrine->setNearestStation($station, 10);

        Livewire::test(StationsRelationManager::class, ['ownerRecord' => $shrine, 'pageClass' => EditShrine::class])
            ->callAction(TestAction::make(EditAction::class)->table($station), ['walk_minutes' => 4])
            ->assertHasNoFormErrors();

        expect($shrine->fresh()->nearestStation()->pivot->walk_minutes)->toBe(4);
    });
});

describe('参拝後のお店の紐づけ', function () {
    it('登録済みのお店を、距離とおすすめつきで追加できる', function () {
        $shrine = Shrine::factory()->create();
        $shop = Shop::factory()->create();

        Livewire::test(ShopsRelationManager::class, ['ownerRecord' => $shrine, 'pageClass' => EditShrine::class])
            ->callAction(TestAction::make(AttachAction::class)->table(), [
                'recordId' => $shop->id,
                'distance' => '徒歩3分',
                'recommend' => '鴨せいろと冷酒',
            ])
            ->assertHasNoFormErrors();

        $attached = $shrine->fresh()->shops->first();
        expect($attached->is($shop))->toBeTrue()
            ->and($attached->pivot->distance)->toBe('徒歩3分')
            ->and($attached->pivot->recommend)->toBe('鴨せいろと冷酒');
    });

    it('新しいお店をその場で作って追加できる', function () {
        $shrine = Shrine::factory()->create();

        Livewire::test(ShopsRelationManager::class, ['ownerRecord' => $shrine, 'pageClass' => EditShrine::class])
            ->callAction(TestAction::make(CreateAction::class)->table(), [
                'name' => '山の上の茶屋',
                'genre' => '甘味',
                'budget' => '800円〜',
                'has_sake' => false,
                'solo_friendly' => true,
                'distance' => '境内',
                'recommend' => '抹茶わらび餅',
            ])
            ->assertHasNoFormErrors();

        $shop = Shop::firstWhere('name', '山の上の茶屋');
        expect($shop->solo_friendly)->toBeTrue()
            ->and($shrine->fresh()->shops->first()->pivot->recommend)->toBe('抹茶わらび餅');
    });

    it('距離とおすすめは必須', function () {
        $shrine = Shrine::factory()->create();
        $shop = Shop::factory()->create();

        Livewire::test(ShopsRelationManager::class, ['ownerRecord' => $shrine, 'pageClass' => EditShrine::class])
            ->callAction(TestAction::make(AttachAction::class)->table(), ['recordId' => $shop->id, 'distance' => '', 'recommend' => ''])
            ->assertHasFormErrors(['distance' => 'required', 'recommend' => 'required']);

        expect($shrine->fresh()->shops)->toBeEmpty();
    });
});
