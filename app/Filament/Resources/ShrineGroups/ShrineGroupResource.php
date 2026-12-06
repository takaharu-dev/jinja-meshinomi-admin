<?php

declare(strict_types=1);

namespace App\Filament\Resources\ShrineGroups;

use App\Filament\Resources\ShrineGroups\Pages\CreateShrineGroup;
use App\Filament\Resources\ShrineGroups\Pages\EditShrineGroup;
use App\Filament\Resources\ShrineGroups\Pages\ListShrineGroups;
use App\Filament\Resources\ShrineGroups\Schemas\ShrineGroupForm;
use App\Filament\Resources\ShrineGroups\Tables\ShrineGroupsTable;
use App\Filament\Support\NavigationGroups;
use App\Models\ShrineGroup;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ShrineGroupResource extends Resource
{
    protected static ?string $model = ShrineGroup::class;

    protected static ?string $modelLabel = 'くくり';

    /** メニュー・一覧の見出し・パンくずに出る。「一覧」と付けて、開くと一覧が見えることを伝える */
    protected static ?string $pluralModelLabel = 'くくりの一覧';

    /** 「設定」グループの中なので、メニューには名前だけを出す */
    protected static ?string $navigationLabel = 'くくり';

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|UnitEnum|null $navigationGroup = NavigationGroups::SETTINGS;

    protected static ?int $navigationSort = 7;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleGroup;

    public static function form(Schema $schema): Schema
    {
        return ShrineGroupForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ShrineGroupsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShrineGroups::route('/'),
            'create' => CreateShrineGroup::route('/create'),
            'edit' => EditShrineGroup::route('/{record}/edit'),
        ];
    }
}
