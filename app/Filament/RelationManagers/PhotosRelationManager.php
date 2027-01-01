<?php

declare(strict_types=1);

namespace App\Filament\RelationManagers;

use App\Models\Photo;
use App\Support\PhotoOptimizer;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * 写真（神社・参拝記録・お店・祭神・地酒・特集で共通）。
 * フリー素材を使うときは、撮影者・ライセンス・元の URL を入れる（本体で出典として表示する）。
 *
 * 保存先のディスクとフォルダは config/admin.php の photos（ADMIN_PHOTO_DISK）で決める。
 * public から s3 / R2 に切り替えても、この画面は変えなくてよい。
 * ファイルの削除は Photo モデルの deleted イベントで行う。
 * アップロードした写真は元のまま保存せず、PhotoOptimizer で縮めて WebP にしてから保存する。
 */
class PhotosRelationManager extends RelationManager
{
    protected static string $relationship = 'photos';

    protected static ?string $title = '写真';

    protected static ?string $modelLabel = '写真';

    /** アップロードできる大きさの上限（KB）。スマホの写真がそのまま入る大きさにする */
    public const int MAX_SIZE_KB = 10240;

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            FileUpload::make('path')
                ->label('写真')
                ->image()
                ->disk(config('admin.photos.disk'))
                ->directory(config('admin.photos.directory'))
                ->visibility('public')
                ->maxSize(self::MAX_SIZE_KB)
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                // 元の大きさのままだと重いので、縮めて WebP にし、キャッシュの指定を付けて保存する
                ->saveUploadedFileUsing(
                    fn (TemporaryUploadedFile $file): string => app(PhotoOptimizer::class)->store($file->get()),
                )
                // 差し替えたときに古いファイル（幅を縮めた写真も）が残らないようにする
                ->deleteUploadedFileUsing(fn (string $file) => Photo::disk()->delete((new Photo(['path' => $file]))->allPaths()))
                ->required()
                ->columnSpanFull(),
            TextInput::make('caption')
                ->label('説明')
                ->helperText('画像の alt にも使う。何が写っているかを短く（例：愛宕神社の出世の石段）')
                ->maxLength(255)
                ->columnSpanFull(),
            Fieldset::make('出典（フリー素材・生成AIのとき）')
                ->columns(2)
                ->schema([
                    TextInput::make('credit')
                        ->label('撮影者・作者')
                        ->placeholder('Wikimedia Commons の作者名／生成AIで作成')
                        ->helperText('サイトに出典として出す。自分で撮った写真なら空のまま。生成AIの画像は「生成AIで作成」と書く')
                        ->maxLength(255),
                    TextInput::make('license')
                        ->label('ライセンス')
                        ->placeholder('CC BY-SA 4.0')
                        ->helperText('フリー素材のとき。CC0・CC BY・CC BY-SA・パブリックドメインのものだけ使う（NC・ND は使わない）')
                        ->maxLength(255),
                    TextInput::make('source_url')
                        ->label('元のページの URL')
                        ->helperText('フリー素材のとき')
                        ->url()
                        ->maxLength(2048)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('caption')
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('path')
                    ->label('写真')
                    ->disk(config('admin.photos.disk'))
                    ->imageHeight(64),
                TextColumn::make('caption')->label('説明')->placeholder('（説明なし）')->wrap(),
                TextColumn::make('credit')
                    ->label('出典')
                    ->formatStateUsing(fn (?string $state, Photo $record): string => trim($state.' / '.$record->license, ' /'))
                    ->placeholder('自分で撮影'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('写真を追加')
                    // 新しい写真は最後に並べる
                    ->mutateDataUsing(fn (array $data): array => [
                        ...$data,
                        'sort_order' => (int) $this->getOwnerRecord()->photos()->max('sort_order') + 1,
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
