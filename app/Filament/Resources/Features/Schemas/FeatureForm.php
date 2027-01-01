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
use App\Support\FeatureArticle;
use Closure;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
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
                            ->helperText(fn (Get $get): ?string => self::isArticle($get) ? null : '「件数を入れる」をオンにすると、%d に並べる神社の数が入る')
                            ->required()
                            ->maxLength(255)
                            ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                if (! self::isArticle($get) && $get('is_numbered') && ! str_contains((string) $value, '%d')) {
                                    $fail('件数を入れるときは、タイトルに %d を入れてください。');
                                }
                            })
                            ->columnSpanFull(),
                        Toggle::make('is_numbered')
                            ->label('タイトルに件数を入れる')
                            ->visible(fn (Get $get): bool => ! self::isArticle($get))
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
                            ->visible(fn (Get $get): bool => ! self::isArticle($get))
                            ->helperText('空行で段落を分ける')
                            ->required()
                            ->rows(8)
                            ->columnSpanFull(),
                        TextInput::make('meta_description')
                            ->label('検索結果に出す説明文')
                            ->helperText(fn (Get $get): string => (self::isArticle($get) ? '空なら一覧に出す説明が出る' : '空なら導入文の先頭が出る').'。120文字までが目安')
                            ->maxLength(255)
                            ->columnSpanFull(),
                    ]),
                Section::make('書き方')
                    ->schema([
                        Radio::make('mode')
                            ->hiddenLabel()
                            ->options([
                                'article' => '自由に書く',
                                'pick' => '神社ごとに書く',
                                'auto' => '条件で自動',
                            ])
                            ->descriptions([
                                'article' => 'ブログのように書いて、途中に写真や神社カードを差し込む',
                                'pick' => '神社を1社ずつ選んで、神社ごとの欄に文章を書く',
                                'auto' => '条件に当てはまる神社を全部並べる',
                            ])
                            ->formatStateUsing(fn (?Feature $record): string => $record?->mode() ?? 'article')
                            ->required()
                            ->live()
                            ->afterStateUpdated(self::fillArticleFromCurated(...)),
                    ]),
                Section::make('本文')
                    ->description('右の「ブロック」から、写真・神社カード・地酒カード・きつさの表を好きな場所に差し込める')
                    ->visible(self::isArticle(...))
                    ->columnSpanFull()
                    ->schema([
                        RichEditor::make('content')
                            ->hiddenLabel()
                            ->json()
                            ->customBlocks(FeatureArticle::BLOCKS)
                            ->toolbarButtons([
                                ['h2', 'h3'],
                                ['bold', 'link'],
                                ['bulletList', 'orderedList', 'blockquote'],
                                ['customBlocks'],
                                ['undo', 'redo'],
                            ])
                            ->activePanel('customBlocks')
                            ->stickyToolbar()
                            ->extraInputAttributes(['style' => 'min-height: 480px; line-height: 2;'])
                            ->required(),
                    ]),
                Section::make('並べる神社と文章')
                    ->description('上から順に並ぶ。つまんで動かすと順番を変えられる。非公開の神社は本体サイトに出ない')
                    ->visible(fn (Get $get): bool => $get('mode') === 'pick')
                    ->columnSpanFull()
                    ->schema([
                        self::itemsRepeater(),
                        Textarea::make('closing')
                            ->label('締めの文章')
                            ->helperText('最後の神社のあとに出る。空行で段落を分ける')
                            ->rows(4),
                    ]),
                Section::make('並べる神社の条件')
                    ->visible(fn (Get $get): bool => $get('mode') === 'auto')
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

    private static function isArticle(Get $get): bool
    {
        return $get('mode') === 'article';
    }

    /**
     * 「神社ごとに書く」で保存した特集を「自由に書く」に変えたとき、本文がまだなければ、書いてある内容を本文に移す。
     * 元の内容は消さないので、書き方を戻せば前の形に戻る。
     */
    private static function fillArticleFromCurated(Get $get, Set $set, ?Feature $record): void
    {
        if (! self::isArticle($get) || ! $record?->is_curated || ! FeatureArticle::isBlank($record->content)) {
            return;
        }

        $set('content', FeatureArticle::fromCurated($record));
        Notification::make()
            ->title('書いてある内容を本文に移しました')
            ->body('最後に保存した内容から作っています。保存するまでは反映されません')
            ->success()
            ->send();
    }

    /**
     * 保存の前に、書き方を列に直し、空の条件を取り除く。選んでいない書き方の内容には触らない。
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function prepareForSave(array $data): array
    {
        $mode = $data['mode'] ?? 'auto';
        unset($data['mode']);
        $data['is_article'] = $mode === 'article';
        // 記事に変えても「神社ごとに書く」だったことは残し、戻したときに元の形になるようにする
        if ($mode !== 'article') {
            $data['is_curated'] = $mode === 'pick';
        }

        if ($mode === 'auto') {
            $data['conditions'] = Feature::normalizeConditions((array) ($data['conditions'] ?? []));
        } else {
            unset($data['conditions']);
        }
        if ($mode === 'article') {
            $data['is_numbered'] = false;
        }

        return $data;
    }
}
