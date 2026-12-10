<?php

declare(strict_types=1);

namespace App\Filament\Resources\Areas\Tables;

use App\Models\Area;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AreasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('prefecture'))
            ->columns([
                TextColumn::make('code')->label('コード')->sortable()->searchable()->placeholder('未設定'),
                TextColumn::make('prefecture.label')->label('都道府県'),
                TextColumn::make('label')->label('表示名')->searchable(),
                TextColumn::make('slug')->label('スラッグ')->searchable(),
                TextColumn::make('public_url')
                    ->label('URL')
                    ->state(fn (Area $record): string => $record->publicUrl())
                    ->url(fn (Area $record): string => $record->publicUrl(), shouldOpenInNewTab: true)
                    ->color('primary'),
                TextColumn::make('stations_count')->counts('stations')->label('駅'),
                TextColumn::make('shrines_count')->counts('shrines')->label('神社'),
            ])
            ->defaultSort(fn ($query) => $query->ordered())
            ->filters([
                SelectFilter::make('prefecture_id')
                    ->label('都道府県')
                    ->relationship('prefecture', 'label', fn ($query) => $query->ordered())
                    ->preload(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
