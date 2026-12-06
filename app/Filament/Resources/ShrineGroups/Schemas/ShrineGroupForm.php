<?php

declare(strict_types=1);

namespace App\Filament\Resources\ShrineGroups\Schemas;

use App\Filament\Forms\SlugInput;
use App\Filament\Forms\SortOrderInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ShrineGroupForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('くくり')
                    ->description('「東京十社」「神宮」「大社」「東照宮」「天満宮」など、神社をまとめる呼び名。神社の詳細ページに出る')
                    ->columns(2)
                    ->schema(self::fields()),
            ]);
    }

    /**
     * 神社の編集画面（くくりのタブ）で新しく作るときにも使う。
     *
     * @return list<Component>
     */
    public static function fields(): array
    {
        return [
            TextInput::make('name')
                ->label('表示名')
                ->placeholder('東京十社')
                ->required()
                ->maxLength(255)
                ->unique(table: 'shrine_groups', column: 'name', ignoreRecord: true),
            SlugInput::make()
                ->placeholder('tokyo-jissha')
                ->helperText('小文字の英数字とハイフンだけ（例：tokyo-jissha、tenmangu）。あとでくくり別の一覧ページの URL に使う')
                ->unique(table: 'shrine_groups', column: 'slug', ignoreRecord: true),
            Textarea::make('description')
                ->label('説明')
                ->placeholder('明治天皇が東京の守護として定めた10の神社')
                ->helperText('空でもよい')
                ->rows(3)
                ->maxLength(1000)
                ->columnSpanFull(),
            SortOrderInput::make(),
        ];
    }
}
