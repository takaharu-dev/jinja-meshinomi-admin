<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shrines\RelationManagers;

use App\Filament\Resources\Deities\Schemas\DeityForm;
use Filament\Actions\AttachAction;
use Filament\Actions\CreateAction;
use Filament\Actions\DetachAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * 神社に祀られている神様。神様は複数の神社で使い回すので、登録済みのものを紐づけるか、ここで新しく作る。
 * 並び順（pivot の sort_order）の先頭を主祭神として出す。
 */
class DeitiesRelationManager extends RelationManager
{
    protected static string $relationship = 'deities';

    protected static ?string $title = '祭神';

    protected static ?string $modelLabel = '祭神';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->description('上から順にサイトに出る。いちばん上を主祭神にする（ドラッグで並べ替え）')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('name')->label('名前'),
                TextColumn::make('kana')->label('読みがな')->placeholder('未入力'),
            ])
            ->headerActions([
                AttachAction::make()
                    ->label('登録済みの神様を追加')
                    ->preloadRecordSelect()
                    ->recordSelectSearchColumns(['name', 'kana'])
                    ->schema(fn (AttachAction $action): array => [
                        $action->getRecordSelect()->label('神様'),
                    ])
                    ->mutateDataUsing(fn (array $data): array => [...$data, 'sort_order' => $this->nextSortOrder()]),
                CreateAction::make()
                    ->label('新しい神様を作って追加')
                    ->schema(DeityForm::fields())
                    ->mutateDataUsing(fn (array $data): array => [...$data, 'sort_order' => $this->nextSortOrder()]),
            ])
            ->recordActions([
                DetachAction::make()->label('外す'),
            ]);
    }

    /**
     * 追加した神様は一番下に並べる（既定値 0 のままだと先頭＝主祭神になってしまうため）。
     */
    private function nextSortOrder(): int
    {
        $pivot = $this->getOwnerRecord()->deities()->newPivotQuery();

        return $pivot->exists() ? (int) $pivot->max('sort_order') + 1 : 0;
    }
}
