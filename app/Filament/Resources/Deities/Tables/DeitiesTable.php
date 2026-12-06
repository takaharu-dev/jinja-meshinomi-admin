<?php

declare(strict_types=1);

namespace App\Filament\Resources\Deities\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DeitiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('名前')->searchable()->sortable(),
                TextColumn::make('kana')->label('読みがな')->searchable()->placeholder('未入力'),
                TextColumn::make('slug')->label('スラッグ')->searchable()->placeholder('なし（ページを作らない）'),
                TextColumn::make('shrines_count')->counts('shrines')->label('神社')->sortable(),
            ])
            ->defaultSort('name')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
