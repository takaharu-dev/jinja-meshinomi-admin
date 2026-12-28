<?php

declare(strict_types=1);

namespace App\Filament\Resources\Sakes;

use App\Filament\RelationManagers\PhotosRelationManager;
use App\Filament\Resources\Sakes\Pages\CreateSake;
use App\Filament\Resources\Sakes\Pages\EditSake;
use App\Filament\Resources\Sakes\Pages\ListSakes;
use App\Filament\Resources\Sakes\Schemas\SakeForm;
use App\Filament\Resources\Sakes\Tables\SakesTable;
use App\Filament\Support\NavigationGroups;
use App\Models\Sake;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class SakeResource extends Resource
{
    protected static ?string $model = Sake::class;

    protected static ?string $modelLabel = '地酒';

    /** メニュー・一覧の見出し・パンくずに出る。「一覧」と付けて、開くと一覧が見えることを伝える */
    protected static ?string $pluralModelLabel = '地酒の一覧';

    /** 「一覧を見る」グループの中なので、メニューには名前だけを出す */
    protected static ?string $navigationLabel = '地酒';

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|UnitEnum|null $navigationGroup = NavigationGroups::LISTS;

    protected static ?int $navigationSort = 5;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    /** メニューに件数を出す */
    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::query()->count();
    }

    public static function form(Schema $schema): Schema
    {
        return SakeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SakesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            PhotosRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSakes::route('/'),
            'create' => CreateSake::route('/create'),
            'edit' => EditSake::route('/{record}/edit'),
        ];
    }
}
