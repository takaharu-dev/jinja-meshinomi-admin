<?php

declare(strict_types=1);

namespace App\Filament\RichEditor;

use App\Filament\RelationManagers\PhotosRelationManager;
use App\Models\Photo;
use App\Support\PhotoOptimizer;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor\RichContentCustomBlock;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Fieldset;
use Filament\Support\Icons\Heroicon;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * 記事の途中に差し込む写真。ほかの写真と同じく、縮めて WebP にしてから保存する。
 * 記事から外してもファイルは消さない（切り取って別の場所に貼ることがあるため）。
 */
class PhotoBlock extends RichContentCustomBlock
{
    public static function getId(): string
    {
        return 'photo';
    }

    public static function getLabel(): string
    {
        return '写真';
    }

    public static function getIcon(): BackedEnum
    {
        return Heroicon::OutlinedPhoto;
    }

    public static function configureEditorAction(Action $action): Action
    {
        return $action
            ->schema([
                FileUpload::make('path')
                    ->label('写真')
                    ->image()
                    ->disk(config('admin.photos.disk'))
                    ->directory(config('admin.photos.directory'))
                    ->visibility('public')
                    ->maxSize(PhotosRelationManager::MAX_SIZE_KB)
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): string => app(PhotoOptimizer::class)->store($file->get()))
                    ->required(),
                TextInput::make('caption')
                    ->label('説明')
                    ->helperText('写真の下に出る。何が写っているかを短く（例：御岩神社の参道）')
                    ->maxLength(255),
                Fieldset::make('出典（フリー素材・生成AIのとき）')
                    ->columns(1)
                    ->schema([
                        TextInput::make('credit')
                            ->label('撮影者・作者')
                            ->helperText('自分で撮った写真なら空のまま。生成AIの画像は「生成AIで作成」と書く')
                            ->maxLength(255),
                        TextInput::make('license')->label('ライセンス')->placeholder('CC BY-SA 4.0')->maxLength(255),
                        TextInput::make('source_url')
                            ->label('元のページの URL')
                            ->url()
                            ->rule('starts_with:https://,http://')
                            ->maxLength(2048),
                    ]),
            ])
            ->mutateDataUsing(fn (array $data): array => self::withSize($data));
    }

    /**
     * 写真の幅・高さを入れる（本体で、画面に合う大きさの写真を選ぶのに使う）。
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function withSize(array $data): array
    {
        $photo = new Photo(['path' => $data['path']]);
        $photo->fillSize();

        return [...$data, 'width' => $photo->width, 'height' => $photo->height];
    }

    public static function toPreviewHtml(array $config): string
    {
        return view('filament.article.photo', [
            'url' => filled($config['path'] ?? null) ? Photo::disk()->url($config['path']) : null,
            'config' => $config,
        ])->render();
    }

    public static function toHtml(array $config, array $data): string
    {
        return self::toPreviewHtml($config);
    }
}
