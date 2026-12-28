<?php

declare(strict_types=1);

namespace App\Filament\Resources\Sakes\Schemas;

use App\Models\Sake;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class SakeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('地酒')
                    ->description(fn (string $operation): string => 'その土地で有名なお酒。神社ごとの御神酒・おすすめ銘柄は、神社の編集画面で入れる'
                        .($operation === 'create' ? '。写真は保存したあと、画面の下のタブで追加する' : ''))
                    ->columns(2)
                    ->schema([
                        Select::make('prefecture_id')
                            ->label('都道府県')
                            ->relationship('prefecture', 'label', fn ($query) => $query->ordered())
                            ->required()
                            ->searchable()
                            ->preload(),
                        TextInput::make('name')
                            ->label('お酒の名前')
                            ->placeholder('浦霞')
                            ->required()
                            ->maxLength(255)
                            ->unique(
                                table: Sake::class,
                                column: 'name',
                                ignoreRecord: true,
                                modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('prefecture_id', $get('prefecture_id')),
                            ),
                        TextInput::make('brewery')
                            ->label('酒蔵')
                            ->placeholder('佐浦')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('municipality')
                            ->label('酒蔵のある市区町村')
                            ->placeholder('塩竈市')
                            ->maxLength(255),
                        Textarea::make('description')
                            ->label('紹介')
                            ->helperText('段落は空行で区切る')
                            ->rows(4)
                            ->columnSpanFull(),
                    ]),
                Section::make('ゆかりの神社')
                    ->description('御神酒の蔵元や、名前の由来になった神社があるとき。なければ空のまま')
                    ->schema([
                        Select::make('shrine_id')
                            ->label('神社')
                            ->relationship('shrine', 'name')
                            ->searchable(['name', 'kana'])
                            ->preload()
                            ->placeholder('なし'),
                        TextInput::make('shrine_note')
                            ->label('つながり')
                            ->placeholder('鹽竈神社の御神酒を造ってきた蔵')
                            ->maxLength(255),
                    ]),
            ]);
    }
}
