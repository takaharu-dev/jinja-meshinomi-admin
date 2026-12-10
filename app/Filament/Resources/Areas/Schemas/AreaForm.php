<?php

declare(strict_types=1);

namespace App\Filament\Resources\Areas\Schemas;

use App\Filament\Forms\SlugInput;
use App\Models\Prefecture;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class AreaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('市区町村')
                    ->columns(2)
                    ->schema([
                        Select::make('prefecture_id')
                            ->label('都道府県')
                            ->relationship('prefecture', 'label', fn ($query) => $query->ordered())
                            ->required()
                            ->preload()
                            ->live(),
                        TextInput::make('label')
                            ->label('表示名')
                            ->placeholder('港区')
                            ->required()
                            ->maxLength(255),
                        SlugInput::make(scope: 'prefecture_id')
                            ->placeholder('minato')
                            ->helperText('市区町村名のローマ字（例：minato、kamakura）。URL の2段目（/tokyo/minato/…）になる。同じ都道府県の中で重ならなければよい'),
                        TextInput::make('code')
                            ->label('市区町村コード')
                            ->placeholder('13103')
                            ->helperText('5桁（例：港区 13103）。頭2桁は都道府県コード。この順に並ぶ。分からなければ空のままにして、あとで artisan areas:fill-codes で入れられる')
                            ->regex('/^\d{5}$/')
                            ->validationMessages(['regex' => '5桁の数字で入れてください'])
                            ->unique(ignoreRecord: true)
                            ->rule(fn (Get $get) => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                $prefCode = Prefecture::find($get('prefecture_id'))?->code;
                                if (filled($value) && $prefCode !== null && ! str_starts_with((string) $value, $prefCode)) {
                                    $fail("頭2桁が都道府県コード（{$prefCode}）と違います");
                                }
                            }),
                    ]),
            ]);
    }
}
