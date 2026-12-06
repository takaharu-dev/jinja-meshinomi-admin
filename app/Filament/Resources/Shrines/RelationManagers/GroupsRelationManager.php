<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shrines\RelationManagers;

use App\Filament\Resources\ShrineGroups\Schemas\ShrineGroupForm;
use Filament\Actions\AttachAction;
use Filament\Actions\CreateAction;
use Filament\Actions\DetachAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * 神社のくくり（東京十社・神宮・大社 など）。並び順は「くくり」の画面の並び順に従う。
 */
class GroupsRelationManager extends RelationManager
{
    protected static string $relationship = 'groups';

    protected static ?string $title = 'くくり';

    protected static ?string $modelLabel = 'くくり';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')->label('くくり'),
                TextColumn::make('slug')->label('スラッグ'),
            ])
            ->headerActions([
                AttachAction::make()
                    ->label('登録済みのくくりを追加')
                    ->preloadRecordSelect()
                    ->recordSelectOptionsQuery(fn (Builder $query) => $query->orderBy('sort_order')->orderBy('id'))
                    ->schema(fn (AttachAction $action): array => [
                        $action->getRecordSelect()->label('くくり'),
                    ]),
                CreateAction::make()
                    ->label('新しいくくりを作って追加')
                    ->schema(ShrineGroupForm::fields()),
            ])
            ->recordActions([
                DetachAction::make()->label('外す'),
            ]);
    }
}
