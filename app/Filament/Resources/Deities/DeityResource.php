<?php

declare(strict_types=1);

namespace App\Filament\Resources\Deities;

use App\Filament\RelationManagers\PhotosRelationManager;
use App\Filament\Resources\Deities\Pages\CreateDeity;
use App\Filament\Resources\Deities\Pages\EditDeity;
use App\Filament\Resources\Deities\Pages\ListDeities;
use App\Filament\Resources\Deities\Schemas\DeityForm;
use App\Filament\Resources\Deities\Tables\DeitiesTable;
use App\Filament\Support\NavigationGroups;
use App\Models\Deity;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class DeityResource extends Resource
{
    protected static ?string $model = Deity::class;

    protected static ?string $modelLabel = '祭神';

    /** メニュー・一覧の見出し・パンくずに出る。「一覧」と付けて、開くと一覧が見えることを伝える */
    protected static ?string $pluralModelLabel = '祭神の一覧';

    /** 「設定」グループの中なので、メニューには名前だけを出す */
    protected static ?string $navigationLabel = '祭神';

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|UnitEnum|null $navigationGroup = NavigationGroups::SETTINGS;

    protected static ?int $navigationSort = 6;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    public static function form(Schema $schema): Schema
    {
        return DeityForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DeitiesTable::configure($table);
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
            'index' => ListDeities::route('/'),
            'create' => CreateDeity::route('/create'),
            'edit' => EditDeity::route('/{record}/edit'),
        ];
    }
}
