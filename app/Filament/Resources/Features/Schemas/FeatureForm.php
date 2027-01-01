<?php

declare(strict_types=1);

namespace App\Filament\Resources\Features\Schemas;

use App\Filament\Forms\SlugInput;
use App\Filament\Forms\SortOrderInput;
use App\Models\Area;
use App\Models\Feature;
use App\Models\FeatureShrine;
use App\Models\Shrine;
use App\Models\Worry;
use Closure;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class FeatureForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('記事')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label('タイトル')
                            ->placeholder('仕事でモヤモヤした日に行きたい神社%d選')
                            ->helperText('「件数を入れる」をオンにすると、%d に並べる神社の数が入る')
                            ->required()
                            ->maxLength(255)
                            ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                if ($get('is_numbered') && ! str_contains((string) $value, '%d')) {
                                    $fail('件数を入れるときは、タイトルに %d を入れてください。');
                                }
                            })
                            ->columnSpanFull(),
                        Toggle::make('is_numbered')
                            ->label('タイトルに件数を入れる')
                            ->live(),
                        SlugInput::make()
                            ->placeholder('career'),
                        TextInput::make('summary')
                            ->label('一覧に出す説明')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Textarea::make('lead')
                            ->label('導入文')
                            ->helperText('空行で段落を分ける')
                            ->required()
                            ->rows(8)
                            ->columnSpanFull(),
                        TextInput::make('meta_description')
                            ->label('検索結果に出す説明文')
                            ->helperText('空なら導入文の先頭が出る。120文字までが目安')
                            ->maxLength(255)
                            ->columnSpanFull(),
                    ]),
                Section::make('神社の並べ方')
                    ->schema([
                        Radio::make('is_curated')
                            ->hiddenLabel()
                            ->options([
                                0 => '条件で自動',
                                1 => '手で選ぶ',
                            ])
                            ->descriptions([
                                0 => '条件に当てはまる神社を全部並べる',
                                1 => '神社を1社ずつ選んで、神社ごとに文章を書く',
                            ])
                            ->formatStateUsing(fn (mixed $state): int => (int) $state)
                            ->default(0)
                            ->required()
                            ->live(),
                    ]),
                Section::make('並べる神社と文章')
                    ->description('上から順に並ぶ。つまんで動かすと順番を変えられる。非公開の神社は本体サイトに出ない')
                    ->visible(fn (Get $get): bool => (bool) $get('is_curated'))
                    ->columnSpanFull()
                    ->schema([
                        self::itemsRepeater(),
                        Textarea::make('closing')
                            ->label('締めの文章')
                            ->helperText('最後の神社のあとに出る。空行で段落を分ける')
                            ->rows(4),
                    ]),
                Section::make('並べる神社の条件')
                    ->visible(fn (Get $get): bool => ! $get('is_curated'))
                    ->description('本体の「神社を探す」と同じ条件。当てはまる公開中の神社が自動で並ぶ。空の条件は使わない')
                    ->columns(2)
                    ->schema([
                        Select::make('conditions.worry')
                            ->label('悩み')
                            ->options(fn (): array => Worry::query()->ordered()->pluck('label', 'slug')->all())
                            ->placeholder('指定しない'),
                        Select::make('conditions.area')
                            ->label('市区町村')
                            ->options(fn (): array => Area::query()->ordered()->pluck('label', 'slug')->all())
                            ->placeholder('指定しない'),
                        CheckboxList::make('conditions.k')
                            ->label('こだわり')
                            ->options(Feature::KODAWARI)
                            ->columns(2)
                            ->columnSpanFull(),
                        TextInput::make('conditions.q')
                            ->label('キーワード')
                            ->placeholder('神楽坂')
                            ->helperText('神社名・住所・紹介文などに含まれる言葉')
                            ->maxLength(255)
                            ->columnSpanFull(),
                    ]),
                Section::make('公開・表示')
                    ->columns(2)
                    ->schema([
                        Toggle::make('is_published')
                            ->label('公開する')
                            ->helperText('オフのあいだは本体サイトに出ない'),
                        SortOrderInput::make()
                            ->helperText('小さい順に並ぶ。先頭の特集がトップページのメインになる'),
                    ]),
            ]);
    }

    private static function itemsRepeater(): Repeater
    {
        return Repeater::make('items')
            ->hiddenLabel()
            ->relationship()
            ->orderColumn('sort_order')
            ->minItems(1)
            ->defaultItems(1)
            ->addActionLabel('神社を追加')
            ->collapsible()
            // 折りたたんで並べ替えるときに、どの神社か分かるようにする
            ->itemLabel(fn (array $state): ?string => filled($state['shrine_id'] ?? null)
                ? Shrine::query()->whereKey($state['shrine_id'])->value('name')
                : null)
            ->columns(2)
            ->schema([
                Select::make('shrine_id')
                    ->label('神社')
                    ->relationship('shrine', 'name', fn (Builder $query): Builder => $query->with('area')->orderBy('name'))
                    ->getOptionLabelFromRecordUsing(fn (Shrine $record): string => $record->name.'（'.$record->area->label.'）'.($record->is_published ? '' : '※非公開'))
                    ->searchable(['name', 'kana'])
                    ->preload()
                    ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                    ->distinct()
                    ->required(),
                Select::make('difficulty')
                    ->label('きつさ')
                    ->options(FeatureShrine::DIFFICULTIES)
                    ->placeholder('出さない')
                    ->helperText('1社でも入れると、記事のはじめに比べる表が出る'),
                TextInput::make('heading')
                    ->label('見出し')
                    ->placeholder('登って、登って、その先に')
                    ->helperText('神社名のあとに出る')
                    ->maxLength(255)
                    ->columnSpanFull(),
                Textarea::make('body')
                    ->label('本文')
                    ->helperText('空行で段落を分ける')
                    ->rows(7)
                    ->columnSpanFull(),
            ]);
    }

    /**
     * 保存の前に、空の条件を取り除く。手で選ぶ特集では条件の欄が出ないので、今ある条件には触らない。
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function prepareForSave(array $data): array
    {
        if ($data['is_curated'] ?? false) {
            unset($data['conditions']);

            return $data;
        }

        $data['conditions'] = Feature::normalizeConditions((array) ($data['conditions'] ?? []));

        return $data;
    }
}
