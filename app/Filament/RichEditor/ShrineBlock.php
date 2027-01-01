<?php

declare(strict_types=1);

namespace App\Filament\RichEditor;

use App\Models\Shrine;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor\RichContentCustomBlock;
use Filament\Forms\Components\Select;
use Filament\Support\Icons\Heroicon;

/** 記事の途中に差し込む神社カード（写真・名前・キャッチコピー・詳細ページへのリンク） */
class ShrineBlock extends RichContentCustomBlock
{
    public static function getId(): string
    {
        return 'shrine';
    }

    public static function getLabel(): string
    {
        return '神社カード';
    }

    public static function getIcon(): BackedEnum
    {
        return Heroicon::OutlinedBuildingLibrary;
    }

    public static function configureEditorAction(Action $action): Action
    {
        return $action
            ->modalDescription('写真・名前・場所・キャッチコピーが並び、押すと神社のページに移るカードです')
            ->schema([self::shrineSelect()]);
    }

    public static function shrineSelect(): Select
    {
        return Select::make('shrine_id')
            ->label('神社')
            ->options(fn (): array => Shrine::query()->with('area')->orderBy('name')->get()
                ->mapWithKeys(fn (Shrine $s): array => [$s->id => $s->name.'（'.$s->area->label.'）'.($s->is_published ? '' : '※非公開')])
                ->all())
            ->searchable()
            ->required();
    }

    public static function toPreviewHtml(array $config): string
    {
        return view('filament.article.shrine', ['shrine' => Shrine::with(['area', 'photos'])->find($config['shrine_id'] ?? null)])->render();
    }

    public static function toHtml(array $config, array $data): string
    {
        return self::toPreviewHtml($config);
    }
}
