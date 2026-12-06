<?php

declare(strict_types=1);

use App\Filament\Resources\Deities\Pages\CreateDeity;
use App\Filament\Resources\Deities\Pages\ListDeities;
use App\Filament\Resources\ShrineGroups\Pages\CreateShrineGroup;
use App\Filament\Resources\ShrineGroups\Pages\ListShrineGroups;
use App\Filament\Resources\Shrines\Pages\EditShrine;
use App\Filament\Resources\Shrines\RelationManagers\DeitiesRelationManager;
use App\Filament\Resources\Shrines\RelationManagers\GroupsRelationManager;
use App\Models\Deity;
use App\Models\Shrine;
use App\Models\ShrineGroup;
use App\Models\User;
use App\Support\KanaRomaji;
use Filament\Actions\AttachAction;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DetachAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\QueryException;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

describe('祭神の画面', function () {
    it('一覧に表示される', function () {
        $deities = Deity::factory()->count(2)->create();

        Livewire::test(ListDeities::class)
            ->assertOk()
            ->assertCanSeeTableRecords($deities);
    });

    it('名前と読みがなで作れる。読みがなは空でもよい', function () {
        Livewire::test(CreateDeity::class)
            ->fillForm(['name' => '天照大御神', 'kana' => 'あまてらすおおみかみ'])
            ->call('create')
            ->assertHasNoFormErrors();
        Livewire::test(CreateDeity::class)
            ->fillForm(['name' => '菅原道真公', 'kana' => ''])
            ->call('create')
            ->assertHasNoFormErrors();

        expect(Deity::firstWhere('name', '天照大御神')->kana)->toBe('あまてらすおおみかみ')
            ->and(Deity::firstWhere('name', '菅原道真公')->kana)->toBeNull();
    });

    it('同じ名前は作れない', function () {
        Deity::factory()->create(['name' => '天照大御神']);

        Livewire::test(CreateDeity::class)
            ->fillForm(['name' => '天照大御神'])
            ->call('create')
            ->assertHasFormErrors(['name' => 'unique']);
    });

    it('神社に使われている祭神は消せず、通知で理由を出す', function () {
        $deity = Deity::factory()->create();
        Shrine::factory()->create()->deities()->attach($deity);

        Livewire::test(ListDeities::class)
            ->callTableAction(DeleteAction::class, $deity)
            ->assertNotified('ほかのデータで使われているため、削除できません');

        expect(Deity::find($deity->id))->not->toBeNull();
    });
});

describe('くくりの画面', function () {
    it('一覧に並び順で表示される', function () {
        $groups = collect([
            ShrineGroup::factory()->create(['sort_order' => 2]),
            ShrineGroup::factory()->create(['sort_order' => 1]),
        ]);

        Livewire::test(ListShrineGroups::class)
            ->assertOk()
            ->assertCanSeeTableRecords($groups->sortBy('sort_order'), inOrder: true);
    });

    it('作れる', function () {
        Livewire::test(CreateShrineGroup::class)
            ->fillForm([
                'name' => '東京十社',
                'slug' => 'tokyo-jissha',
                'description' => '明治天皇が東京の守護として定めた10の神社',
                'sort_order' => 1,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        expect(ShrineGroup::firstWhere('slug', 'tokyo-jissha')->name)->toBe('東京十社');
    });

    it('入力内容を検証する', function (array $input, array $errors) {
        ShrineGroup::factory()->create(['name' => '東京十社', 'slug' => 'tokyo-jissha']);

        Livewire::test(CreateShrineGroup::class)
            ->fillForm([...['name' => '天満宮', 'slug' => 'tenmangu', 'sort_order' => 0], ...$input])
            ->call('create')
            ->assertHasFormErrors($errors);
    })->with([
        '表示名が重複' => [['name' => '東京十社'], ['name' => 'unique']],
        'スラッグが重複' => [['slug' => 'tokyo-jissha'], ['slug' => 'unique']],
        'スラッグに大文字' => [['slug' => 'Tenmangu'], ['slug' => 'regex']],
        '表示名が空' => [['name' => ''], ['name' => 'required']],
    ]);

    it('神社に使われているくくりは消せず、通知で理由を出す', function () {
        $group = ShrineGroup::factory()->create();
        Shrine::factory()->create()->groups()->attach($group);

        Livewire::test(ListShrineGroups::class)
            ->callTableAction(DeleteAction::class, $group)
            ->assertNotified('ほかのデータで使われているため、削除できません');

        expect(ShrineGroup::find($group->id))->not->toBeNull();
    });
});

describe('神社の祭神の紐づけ', function () {
    it('登録済みの神様を追加すると、あとから追加したものほど下に並ぶ', function () {
        $shrine = Shrine::factory()->create();
        $first = Deity::factory()->create();
        $second = Deity::factory()->create();

        $component = Livewire::test(DeitiesRelationManager::class, ['ownerRecord' => $shrine, 'pageClass' => EditShrine::class]);
        $component->callAction(TestAction::make(AttachAction::class)->table(), ['recordId' => $first->id])
            ->assertHasNoFormErrors();
        $component->callAction(TestAction::make(AttachAction::class)->table(), ['recordId' => $second->id])
            ->assertHasNoFormErrors();

        expect($shrine->fresh()->deities->pluck('id')->all())->toBe([$first->id, $second->id]);
    });

    it('新しい神様をその場で作って追加できる', function () {
        $shrine = Shrine::factory()->create();
        $shrine->deities()->attach(Deity::factory()->create(), ['sort_order' => 0]);

        Livewire::test(DeitiesRelationManager::class, ['ownerRecord' => $shrine, 'pageClass' => EditShrine::class])
            ->callAction(TestAction::make(CreateAction::class)->table(), ['name' => '火産霊命', 'kana' => 'ほむすびのみこと'])
            ->assertHasNoFormErrors();

        expect($shrine->fresh()->deities->last()->name)->toBe('火産霊命');
    });

    it('外せる。神様そのものは残る', function () {
        $shrine = Shrine::factory()->create();
        $deity = Deity::factory()->create();
        $shrine->deities()->attach($deity);

        Livewire::test(DeitiesRelationManager::class, ['ownerRecord' => $shrine, 'pageClass' => EditShrine::class])
            ->callAction(TestAction::make(DetachAction::class)->table($deity));

        expect($shrine->fresh()->deities)->toBeEmpty()
            ->and(Deity::find($deity->id))->not->toBeNull();
    });
});

describe('神社のくくりの紐づけ', function () {
    it('登録済みのくくりを追加でき、くくりの並び順で並ぶ', function () {
        $shrine = Shrine::factory()->create();
        $later = ShrineGroup::factory()->create(['sort_order' => 2]);
        $earlier = ShrineGroup::factory()->create(['sort_order' => 1]);

        $component = Livewire::test(GroupsRelationManager::class, ['ownerRecord' => $shrine, 'pageClass' => EditShrine::class]);
        $component->callAction(TestAction::make(AttachAction::class)->table(), ['recordId' => $later->id])
            ->assertHasNoFormErrors();
        $component->callAction(TestAction::make(AttachAction::class)->table(), ['recordId' => $earlier->id])
            ->assertHasNoFormErrors();

        expect($shrine->fresh()->groups->pluck('id')->all())->toBe([$earlier->id, $later->id]);
    });

    it('新しいくくりをその場で作って追加できる', function () {
        $shrine = Shrine::factory()->create();

        Livewire::test(GroupsRelationManager::class, ['ownerRecord' => $shrine, 'pageClass' => EditShrine::class])
            ->callAction(TestAction::make(CreateAction::class)->table(), ['name' => '東京十社', 'slug' => 'tokyo-jissha', 'sort_order' => 0])
            ->assertHasNoFormErrors();

        expect($shrine->fresh()->groups->pluck('slug')->all())->toBe(['tokyo-jissha']);
    });

    it('外せる', function () {
        $shrine = Shrine::factory()->create();
        $group = ShrineGroup::factory()->create();
        $shrine->groups()->attach($group);

        Livewire::test(GroupsRelationManager::class, ['ownerRecord' => $shrine, 'pageClass' => EditShrine::class])
            ->callAction(TestAction::make(DetachAction::class)->table($group));

        expect($shrine->fresh()->groups)->toBeEmpty();
    });
});

describe('テーブル', function () {
    it('神社を消すと祭神・くくりの紐づけも消え、祭神・くくりは残る', function () {
        $shrine = Shrine::factory()->create();
        $shrine->deities()->attach(Deity::factory()->create());
        $shrine->groups()->attach(ShrineGroup::factory()->create());

        $shrine->delete();

        $this->assertDatabaseEmpty('shrine_deity');
        $this->assertDatabaseEmpty('shrine_shrine_group');
        expect(Deity::count())->toBe(1)->and(ShrineGroup::count())->toBe(1);
    });

    it('同じ神様を1つの神社に2回は紐づけられない', function () {
        $shrine = Shrine::factory()->create();
        $deity = Deity::factory()->create();
        $shrine->deities()->attach($deity);

        $shrine->deities()->attach($deity);
    })->throws(QueryException::class);
});

describe('祭神の slug', function () {
    it('読みがなをローマ字にする', function (string $kana, string $slug) {
        expect(KanaRomaji::convert($kana))->toBe($slug);
    })->with([
        ['すがわらのみちざねこう', 'sugawaranomichizanekou'],
        ['あまてらすおおみかみ', 'amaterasuoomikami'],
        ['しょうけんこうたいごう', 'shoukenkoutaigou'],
        ['くずりゅうのおおかみ', 'kuzuryuunoookami'],
        ['にゃくいちおうじ', 'nyakuichiouji'],
        ['ほっけ', 'hokke'],
        ['マッチ', 'matchi'],
        ['ジョン・まんじろう 2', 'jonmanjirou2'],
    ]);

    it('slug を空のまま作ると読みがなから作り、重なったら番号を付ける', function () {
        $a = Deity::factory()->create(['name' => '天照大御神', 'kana' => 'あまてらすおおみかみ']);
        $b = Deity::factory()->create(['name' => '天照大御神荒御魂', 'kana' => 'あまてらすおおみかみ']);
        $c = Deity::factory()->create(['name' => '読みがなのない神様', 'kana' => null]);

        expect($a->slug)->toBe('amaterasuoomikami')
            ->and($b->slug)->toBe('amaterasuoomikami-2')
            ->and($c->slug)->toBeNull();
    });

    it('画面で slug を指定でき、空なら読みがなから作る', function () {
        Livewire::test(CreateDeity::class)
            ->fillForm(['name' => '菅原道真公', 'slug' => 'tenjin', 'kana' => 'すがわらのみちざねこう'])
            ->call('create')
            ->assertHasNoFormErrors();
        Livewire::test(CreateDeity::class)
            ->fillForm(['name' => '平将門命', 'slug' => '', 'kana' => 'たいらのまさかどのみこと'])
            ->call('create')
            ->assertHasNoFormErrors();

        expect(Deity::firstWhere('name', '菅原道真公')->slug)->toBe('tenjin')
            ->and(Deity::firstWhere('name', '平将門命')->slug)->toBe('tairanomasakadonomikoto');
    });

    it('slug の形と重複を検証する', function () {
        Deity::factory()->create(['slug' => 'tenjin']);

        Livewire::test(CreateDeity::class)
            ->fillForm(['name' => 'A', 'slug' => 'tenjin'])
            ->call('create')
            ->assertHasFormErrors(['slug' => 'unique']);
        Livewire::test(CreateDeity::class)
            ->fillForm(['name' => 'B', 'slug' => 'Ten Jin'])
            ->call('create')
            ->assertHasFormErrors(['slug' => 'regex']);
    });

    it('deities:fill-slugs で slug が空の祭神を埋める', function () {
        $a = Deity::factory()->create(['name' => '大国主大神', 'kana' => 'おおくにぬしのおおかみ']);
        $b = Deity::factory()->create(['name' => '読みなし', 'kana' => null]);
        // 読みがなを入れる前に作られた祭神（slug が空のまま）を再現する
        Deity::query()->whereKey($a->id)->update(['slug' => null]);

        $this->artisan('deities:fill-slugs', ['--dry-run' => true])->assertSuccessful();
        expect($a->fresh()->slug)->toBeNull();

        $this->artisan('deities:fill-slugs')
            ->expectsOutputToContain('入れた: 1件')
            ->expectsOutputToContain('読みなし')
            ->assertSuccessful();
        expect($a->fresh()->slug)->toBe('ookuninushinoookami')
            ->and($b->fresh()->slug)->toBeNull();
    });
});
