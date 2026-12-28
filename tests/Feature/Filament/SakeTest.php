<?php

declare(strict_types=1);

use App\Filament\RelationManagers\PhotosRelationManager;
use App\Filament\Resources\Sakes\Pages\CreateSake;
use App\Filament\Resources\Sakes\Pages\EditSake;
use App\Filament\Resources\Sakes\Pages\ListSakes;
use App\Models\Photo;
use App\Models\Prefecture;
use App\Models\Sake;
use App\Models\Shrine;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    $this->miyagi = Prefecture::factory()->create(['slug' => 'miyagi', 'label' => '宮城県']);
    $this->nagano = Prefecture::factory()->create(['slug' => 'nagano', 'label' => '長野県']);
});

it('一覧に都道府県コードの順で表示される', function () {
    $masumi = Sake::factory()->for($this->nagano)->create();
    $urakasumi = Sake::factory()->for($this->miyagi)->create();

    Livewire::test(ListSakes::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$urakasumi, $masumi], inOrder: true);
});

it('一覧を都道府県で絞れる', function () {
    $masumi = Sake::factory()->for($this->nagano)->create();
    $urakasumi = Sake::factory()->for($this->miyagi)->create();

    Livewire::test(ListSakes::class)
        ->filterTable('prefecture', $this->nagano->id)
        ->assertCanSeeTableRecords([$masumi])
        ->assertCanNotSeeTableRecords([$urakasumi]);
});

it('ゆかりの神社つきで登録できる', function () {
    $shrine = Shrine::factory()->create(['name' => '鹽竈神社']);

    Livewire::test(CreateSake::class)
        ->fillForm([
            'prefecture_id' => $this->miyagi->id,
            'name' => '浦霞',
            'brewery' => '佐浦',
            'municipality' => '塩竈市',
            'shrine_id' => $shrine->id,
            'shrine_note' => '御神酒の蔵元',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Sake::sole())
        ->prefecture_id->toBe($this->miyagi->id)
        ->name->toBe('浦霞')
        ->shrine_id->toBe($shrine->id);
});

it('ゆかりの神社は空でもよい。都道府県・名前・酒蔵は必須', function () {
    Livewire::test(CreateSake::class)
        ->fillForm(['prefecture_id' => $this->miyagi->id, 'name' => '浦霞', 'brewery' => '佐浦'])
        ->call('create')
        ->assertHasNoFormErrors();
    Livewire::test(CreateSake::class)
        ->fillForm(['prefecture_id' => null, 'name' => '', 'brewery' => ''])
        ->call('create')
        ->assertHasFormErrors(['prefecture_id' => 'required', 'name' => 'required', 'brewery' => 'required']);
});

it('同じ都道府県に同じ名前は登録できない。別の都道府県ならできる', function () {
    Sake::factory()->for($this->miyagi)->create(['name' => '男山']);

    Livewire::test(CreateSake::class)
        ->fillForm(['prefecture_id' => $this->miyagi->id, 'name' => '男山', 'brewery' => 'A'])
        ->call('create')
        ->assertHasFormErrors(['name' => 'unique']);
    Livewire::test(CreateSake::class)
        ->fillForm(['prefecture_id' => $this->nagano->id, 'name' => '男山', 'brewery' => 'B'])
        ->call('create')
        ->assertHasNoFormErrors();
});

it('編集して保存でき、写真のタブがある', function () {
    $sake = Sake::factory()->for($this->miyagi)->create();

    Livewire::test(EditSake::class, ['record' => $sake->getRouteKey()])
        ->assertSeeLivewire(PhotosRelationManager::class)
        ->fillForm(['description' => '塩竈の地酒'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($sake->refresh()->description)->toBe('塩竈の地酒');
});

it('写真は photoable_type が sake になり、地酒を消すと写真も消える', function () {
    $sake = Sake::factory()->for($this->miyagi)->create();
    $photo = Photo::factory()->for($sake, 'photoable')->create();
    expect(DB::table('photos')->where('id', $photo->id)->value('photoable_type'))->toBe('sake');

    $sake->delete();

    expect(Photo::find($photo->id))->toBeNull();
});

it('ゆかりの神社を消しても地酒は残る', function () {
    $shrine = Shrine::factory()->create();
    $sake = Sake::factory()->for($this->miyagi)->create(['shrine_id' => $shrine->id]);

    $shrine->delete();

    expect($sake->refresh()->shrine_id)->toBeNull();
});

it('地酒のある都道府県は消せない', function () {
    Sake::factory()->for($this->miyagi)->create();

    $this->miyagi->delete();
})->throws(QueryException::class);
