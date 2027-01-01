<?php

declare(strict_types=1);

namespace App\Filament\RichEditor;

use App\Models\Sake;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor\RichContentCustomBlock;
use Filament\Forms\Components\Select;
use Filament\Support\Icons\Heroicon;

/** 記事の途中に差し込む地酒カード */
class SakeBlock extends RichContentCustomBlock
{
    public static function getId(): string
    {
        return 'sake';
    }

    public static function getLabel(): string
    {
        return '地酒カード';
    }

    public static function getIcon(): BackedEnum
    {
        return Heroicon::OutlinedBeaker;
    }

    public static function configureEditorAction(Action $action): Action
    {
        return $action
            ->modalDescription('「地酒」に登録したお酒の、名前・酒蔵・紹介を出すカードです')
            ->schema([
                Select::make('sake_id')
                    ->label('地酒')
                    ->options(fn (): array => Sake::query()->with('prefecture')->orderBy('name')->get()
                        ->mapWithKeys(fn (Sake $s): array => [$s->id => $s->name.'（'.$s->prefecture->label.'）'])
                        ->all())
                    ->searchable()
                    ->required(),
            ]);
    }

    public static function toPreviewHtml(array $config): string
    {
        return view('filament.article.sake', ['sake' => Sake::with(['prefecture', 'photos'])->find($config['sake_id'] ?? null)])->render();
    }

    public static function toHtml(array $config, array $data): string
    {
        return self::toPreviewHtml($config);
    }
}
