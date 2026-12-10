<?php

declare(strict_types=1);

namespace App\Filament\Resources\Prefectures\Tables;

use App\Models\Prefecture;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PrefecturesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('コード')->sortable()->placeholder('未設定'),
                TextColumn::make('label')->label('表示名')->searchable(),
                TextColumn::make('slug')->label('スラッグ')->searchable(),
                TextColumn::make('public_url')
                    ->label('URL')
                    ->state(fn (Prefecture $record): string => $record->publicUrl())
                    ->url(fn (Prefecture $record): string => $record->publicUrl(), shouldOpenInNewTab: true)
                    ->color('primary'),
                TextColumn::make('areas_count')->counts('areas')->label('市区町村'),
            ])
            ->defaultSort(fn ($query) => $query->ordered())
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
