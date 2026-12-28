<?php

declare(strict_types=1);

namespace App\Filament\Resources\Sakes\Tables;

use App\Models\Prefecture;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SakesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('prefecture.label')->label('都道府県')->searchable(),
                TextColumn::make('name')->label('お酒')->searchable()->sortable(),
                TextColumn::make('brewery')->label('酒蔵')->searchable(),
                TextColumn::make('municipality')->label('市区町村')->searchable()->placeholder('未入力'),
                TextColumn::make('shrine.name')->label('ゆかりの神社')->placeholder('なし'),
                TextColumn::make('photos_count')->counts('photos')->label('写真')->sortable(),
            ])
            // 都道府県コードの順（北から南）に並べる
            ->defaultSort(fn (Builder $query): Builder => $query
                ->orderBy(Prefecture::query()->select('code')->whereColumn('prefectures.id', 'sakes.prefecture_id'))
                ->orderBy('sakes.id'))
            ->filters([
                SelectFilter::make('prefecture')
                    ->label('都道府県')
                    ->relationship('prefecture', 'label', fn ($query) => $query->ordered())
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
