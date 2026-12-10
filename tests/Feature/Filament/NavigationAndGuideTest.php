<?php

declare(strict_types=1);

use App\Filament\Resources\Shrines\Pages\CreateShrine;
use App\Filament\Resources\Shrines\Pages\ListShrines;
use App\Filament\Widgets\ContentStatsWidget;
use App\Models\Photo;
use App\Models\Shop;
use App\Models\Shrine;
use App\Models\ShrineSake;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Widgets\AccountWidget;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

it('メニューが「一覧を見る」「設定」の順に並び、「＋ 登録する」はない', function () {
    $this->get('/admin')
        ->assertOk()
        ->assertSeeInOrder([
            '一覧を見る', '神社', '参拝記録', 'お店', '特集',
            '設定（ふだんは触らない）',
        ])
        ->assertDontSee('＋ 登録する')
        ->assertDontSee('参拝記録を書く');
});

it('メニューの近道から神社の登録画面が開き、見出しは「神社を登録」', function () {
    $this->get('/admin/shrines/create')
        ->assertOk()
        ->assertSee('神社を登録');

    Livewire::test(CreateShrine::class)->assertSee('神社を登録');
});

it('一覧の見出しは「神社の一覧」、右上のボタンは「神社を登録」', function () {
    Livewire::test(ListShrines::class)
        ->assertSee('神社の一覧')
        ->assertActionHasLabel(CreateAction::class, '神社を登録');
});

it('データがないときの一覧に、次にやることを出す', function () {
    Livewire::test(ListShrines::class)
        ->assertSee('まだ登録されていません')
        ->assertSee('右上のボタンから追加できます。');
});

it('神社の一覧のタブで、公開中・非公開・写真がないを切り替えられる', function () {
    $published = Shrine::factory()->published()->create();
    $draft = Shrine::factory()->create();
    Photo::factory()->for($published, 'photoable')->create();

    Livewire::test(ListShrines::class)
        ->set('activeTab', 'published')
        ->assertCanSeeTableRecords([$published])
        ->assertCanNotSeeTableRecords([$draft])
        ->set('activeTab', 'draft')
        ->assertCanSeeTableRecords([$draft])
        ->assertCanNotSeeTableRecords([$published])
        ->set('activeTab', 'no_photos')
        ->assertCanSeeTableRecords([$draft])
        ->assertCanNotSeeTableRecords([$published]);
});

it('神社を作ると、タブで紐づけと写真を追加することを通知で伝える', function () {
    Livewire::test(CreateShrine::class)
        ->fillForm(validShrineInput())
        ->call('create')
        ->assertNotified();
});

it('ダッシュボードにアカウントのカード（ログアウトボタン）は出さない', function () {
    $this->get('/admin')
        ->assertOk()
        ->assertSeeLivewire(ContentStatsWidget::class)
        ->assertDontSeeLivewire(AccountWidget::class);
});

it('ダッシュボードに、神社・悩み・祭神・お店・日本酒などの数が出る', function () {
    $shrines = Shrine::factory()->count(2)->published()->create();
    Shrine::factory()->create();
    ShrineSake::factory()->create(['shrine_id' => $shrines[0]->id, 'recommended_brand' => '澤乃井', 'has_omiki' => true]);
    ShrineSake::factory()->create(['shrine_id' => $shrines[1]->id, 'recommended_brand' => '澤乃井', 'has_omiki' => false]);
    Shop::factory()->create(['has_sake' => true]);
    Shop::factory()->create(['has_sake' => false]);

    Livewire::test(ContentStatsWidget::class)
        ->assertSee('登録の状況')
        ->assertSee('3社')
        ->assertSee('公開中 2社 ／ 非公開 1社')
        ->assertSee('2軒')
        ->assertSee('日本酒が飲めるお店 1軒')
        ->assertSee('1銘柄')
        ->assertSee('御神酒のある神社 1社')
        ->assertSee(route('filament.admin.resources.shrines.index'), escape: false);
});
