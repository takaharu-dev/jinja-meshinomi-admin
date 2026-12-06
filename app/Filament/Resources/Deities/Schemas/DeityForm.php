<?php

declare(strict_types=1);

namespace App\Filament\Resources\Deities\Schemas;

use App\Filament\Forms\SlugInput;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Textarea;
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
                    ->description(fn (string $operation): string => '神社の詳細ページの「ご祭神」に出る。同じ神様は複数の神社で使い回す'
                        .($operation === 'create' ? '。写真は保存したあと、画面の下のタブで追加する' : ''))
                    ->columns(2)
                    ->schema(self::fields()),
                Section::make('紹介')
                    ->description('サイトの祭神ページに出る。空の欄はページに出さない')
                    ->schema([
                        TextInput::make('summary')
                            ->label('ひとこと紹介')
                            ->placeholder('学問の神様として知られる、平安時代の学者・政治家')
                            ->helperText('祭神の一覧のカードと、検索結果の説明文に使う。40字くらいまで')
                            ->maxLength(255),
                        TextInput::make('aliases')
                            ->label('別名')
                            ->placeholder('天神さま・天満大自在天神')
                            ->helperText('「・」で区切る')
                            ->maxLength(255),
                        Textarea::make('description')
                            ->label('どんな神様か')
                            ->helperText('段落は空行で区切る')
                            ->rows(6),
                        Textarea::make('myth')
                            ->label('神話・伝承')
                            ->helperText('有名な神話や言い伝え。段落は空行で区切る')
                            ->rows(6),
                    ]),
                Section::make('ご利益')
                    ->description('サイトの祭神ページで、悩みごとの神社の一覧へリンクする')
                    ->schema([
                        CheckboxList::make('worries')
                            ->hiddenLabel()
                            ->relationship('worries', 'label', fn ($query) => $query->orderBy('sort_order'))
                            ->columns(4),
                    ]),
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
