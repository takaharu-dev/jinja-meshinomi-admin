<?php

declare(strict_types=1);

namespace App\Filament\Resources\Deities\Schemas;

use App\Filament\Forms\SlugInput;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DeityForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('祭神')
                    ->description('神社の詳細ページの「祀られている神様」に出る。同じ神様は複数の神社で使い回す')
                    ->columns(2)
                    ->schema(self::fields()),
            ]);
    }

    /**
     * 神社の編集画面（祭神のタブ）で新しく作るときにも使う。
     *
     * @return list<TextInput>
     */
    public static function fields(): array
    {
        return [
            TextInput::make('name')
                ->label('名前')
                ->placeholder('天照大御神')
                ->helperText('神社によって表記が違う神様は、よく使われる表記にそろえる')
                ->required()
                ->maxLength(255)
                ->unique(table: 'deities', column: 'name', ignoreRecord: true),
            TextInput::make('slug')
                ->label('スラッグ（URL）')
                ->placeholder('空なら読みがなから自動で作る')
                ->helperText('サイトの祭神ページの URL（/deities/スラッグ）。小文字の英数字とハイフンだけ。空のまま保存すると読みがなから作る')
                ->maxLength(255)
                ->regex(SlugInput::PATTERN)
                ->unique(table: 'deities', column: 'slug', ignoreRecord: true),
            TextInput::make('kana')
                ->label('読みがな')
                ->placeholder('あまてらすおおみかみ')
                ->helperText('分からなければ空のまま。サイトでは名前にふりがなとして出す。スラッグを空にしておくと、ここから URL を作る')
                ->maxLength(255),
        ];
    }
}
