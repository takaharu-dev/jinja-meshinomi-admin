<?php

declare(strict_types=1);

namespace App\Filament\RichEditor;

use App\Models\FeatureShrine;
use App\Models\Shrine;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor\RichContentCustomBlock;
use Filament\Forms\Components\Select;
use Filament\Support\Icons\Heroicon;

/** 記事の途中に差し込む、きつさを比べる表 */
class LevelsBlock extends RichContentCustomBlock
{
    public static function getId(): string
    {
        return 'levels';
    }

    public static function getLabel(): string
    {
        return 'きつさの表';
    }

    public static function getIcon(): BackedEnum
    {
        return Heroicon::OutlinedStar;
    }

    public static function configureEditorAction(Action $action): Action
    {
        return $action->schema([
            Repeater::make('items')
                ->label('神社ときつさ')
                ->addActionLabel('神社を追加')
                ->minItems(1)
                ->defaultItems(2)
                ->schema([
                    ShrineBlock::shrineSelect()->distinct(),
                    Select::make('difficulty')->label('きつさ')->options(FeatureShrine::DIFFICULTIES)->required(),
                ]),
        ]);
    }

    public static function toPreviewHtml(array $config): string
    {
        $items = collect($config['items'] ?? [])->values();

        return view('filament.article.levels', [
            'items' => $items,
            'shrines' => Shrine::with('area')->findMany($items->pluck('shrine_id'))->keyBy('id'),
        ])->render();
    }

    public static function toHtml(array $config, array $data): string
    {
        return self::toPreviewHtml($config);
    }
}
