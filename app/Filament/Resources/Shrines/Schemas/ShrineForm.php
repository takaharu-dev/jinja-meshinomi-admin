<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shrines\Schemas;

use App\Filament\Forms\SlugInput;
use App\Models\Area;
use App\Models\Shrine;
use App\Support\Geocoder;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class ShrineForm
{
    /** 公式Instagram として受け付ける URL（アカウントのページ）。リールや投稿の URL は受け付けない */
    public const string INSTAGRAM_ACCOUNT_PATTERN = '#^https://(www\\.)?instagram\\.com/[A-Za-z0-9._]{1,30}/?(\\?.*)?$#';

    /** Instagram の投稿・リールの URL（/reel/XXXX/・/p/XXXX/・/アカウント名/reel/XXXX/。?igsh= などが付いていてもよい） */
    public const string INSTAGRAM_POST_PATTERN = '#^https://(www\\.)?instagram\\.com/([A-Za-z0-9._]{1,30}/)?(reel|reels|p)/[A-Za-z0-9_-]{5,64}/?(\\?.*)?$#';

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('基本情報')
                    ->description(fn (string $operation): ?string => $operation === 'create'
                        ? '保存すると編集画面に移ります。悩み・祭神・くくり・最寄り駅・参拝後のお店・写真は、そこで画面の下のタブから追加します。'
                        : null)
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('名前')
                            ->placeholder('愛宕神社')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('kana')
                            ->label('読みがな')
                            ->placeholder('あたごじんじゃ')
                            ->required()
                            ->maxLength(255),
                        SlugInput::make(scope: 'area_id')
                            ->placeholder('atago-jinja')
                            ->helperText('正式名のローマ字をハイフンでつなぐ（例：atago-jinja、tsurugaoka-hachimangu）。URL の3段目になる。同じ市区町村の中で重ならなければよい'),
                        Select::make('area_id')
                            ->label('市区町村')
                            ->relationship('area', 'label', fn ($query) => $query->with('prefecture')->ordered())
                            ->getOptionLabelFromRecordUsing(fn (Area $record): string => $record->prefecture->label.' '.$record->label)
                            ->required()
                            ->preload()
                            ->searchable()
                            ->live(),
                        TextEntry::make('public_path')
                            ->label('公開したときの URL')
                            ->state(fn (?Shrine $record): string => $record?->publicUrl() ?? '保存すると決まります')
                            ->url(fn (?Shrine $record): ?string => $record?->publicUrl(), shouldOpenInNewTab: true)
                            ->color('primary')
                            ->helperText(fn (?Shrine $record): ?string => $record?->is_published ? null : '非公開なので、公開するまでは開いても見つかりません（スラッグや市区町村を変えたら、保存すると URL も変わります）')
                            ->visibleOn('edit')
                            ->columnSpanFull(),
                        TextInput::make('address')
                            ->label('住所')
                            ->placeholder('東京都港区愛宕1-5-3')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        TextInput::make('official_url')
                            ->label('公式サイト')
                            ->placeholder('https://www.atago-jinja.com/')
                            ->helperText('神社の公式サイトの URL。詳細ページにリンクを出す。分からなければ空のまま')
                            ->url()
                            ->rule('starts_with:https://,http://')
                            ->maxLength(2048)
                            ->columnSpanFull(),
                        TextInput::make('instagram_url')
                            ->label('公式Instagram')
                            ->placeholder('https://www.instagram.com/atagojinja/')
                            ->helperText('神社の公式 Instagram アカウントの URL。詳細ページにリンクを出す。やっていなければ空のまま')
                            ->url()
                            ->regex(self::INSTAGRAM_ACCOUNT_PATTERN)
                            ->validationMessages(['regex' => 'Instagram のアカウントの URL（https://www.instagram.com/アカウント名/）を入れてください'])
                            ->maxLength(2048)
                            ->columnSpanFull(),
                        TextInput::make('reel_url')
                            ->label('リール')
                            ->placeholder('https://www.instagram.com/reel/XXXXXXXXXXX/')
                            ->helperText('この神社を紹介したリールの URL。入れた神社だけ、詳細ページに「リールで雰囲気を見る」を出す。まだなければ空のまま')
                            ->url()
                            ->regex(self::INSTAGRAM_POST_PATTERN)
                            ->validationMessages(['regex' => 'Instagram のリール・投稿の URL（https://www.instagram.com/reel/…/）を入れてください'])
                            ->maxLength(2048)
                            ->columnSpanFull(),
                        TextInput::make('latitude')
                            ->label('緯度')
                            ->placeholder('35.664918')
                            ->helperText('詳細ページに地図を埋め込むのに使う。右のボタンで住所から入れられる。ずれていたら Google マップで右クリックして出る数字を貼る')
                            ->numeric()
                            ->minValue(-90)
                            ->maxValue(90)
                            ->requiredWith('longitude')
                            ->suffixAction(self::locateFromAddressAction()),
                        TextInput::make('longitude')
                            ->label('経度')
                            ->placeholder('139.748543')
                            ->helperText('空にすると、地図の代わりに「Googleマップで開く」の枠を出す')
                            ->numeric()
                            ->minValue(-180)
                            ->maxValue(180)
                            ->requiredWith('latitude'),
                    ]),
                Section::make('紹介文')
                    ->description('一覧と詳細ページに出る文章')
                    ->schema([
                        TextInput::make('catch')
                            ->label('キャッチコピー')
                            ->placeholder('86段の「出世の石段」を登りきる')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('benefit')
                            ->label('ご利益')
                            ->placeholder('出世・仕事運')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('highlight')
                            ->label('見どころ')
                            ->helperText('空にすると、詳細ページに見どころの欄を出さない')
                            ->maxLength(255),
                        TextInput::make('after_visit')
                            ->label('参拝後の過ごし方')
                            ->placeholder('境内の茶屋で抹茶わらび餅')
                            ->required()
                            ->maxLength(255),
                    ]),
                Section::make('創建')
                    ->description('公開サイトの神社年表に出る。分からなければ空のまま（年表に出ないだけ）')
                    ->columns(2)
                    ->schema([
                        TextInput::make('founded_label')
                            ->label('創建年')
                            ->placeholder('神護景雲2年（768年）')
                            ->helperText('年表にそのまま出る。言い伝えなら「崇神天皇7年（社伝）」のように書く')
                            ->requiredWith('founded_year,founded_note')
                            ->maxLength(255),
                        TextInput::make('founded_year')
                            ->label('並び順に使う西暦')
                            ->placeholder('768')
                            ->helperText('年表で並べるための数字で、画面には出ない。紀元前はマイナス（前91年なら -91）。神代・有史以前なら空にすると一番上に並ぶ')
                            ->integer()
                            ->minValue(-700)
                            ->maxValue(2100),
                        TextInput::make('founded_note')
                            ->label('創建のいきさつ')
                            ->placeholder('平城京の守護を願って、御蓋山のふもとに社殿が建てられた。')
                            ->maxLength(255)
                            ->columnSpanFull(),
                    ]),
                Section::make('地酒')
                    ->relationship('sake')
                    ->columns(2)
                    ->schema([
                        Toggle::make('has_omiki')
                            ->label('御神酒がある'),
                        TextInput::make('recommended_brand')
                            ->label('おすすめの銘柄')
                            ->maxLength(255),
                    ]),
                Section::make('公開・表示')
                    ->columns(3)
                    ->schema([
                        Toggle::make('is_published')
                            ->label('公開する')
                            ->helperText('オフのあいだは本体サイトに出ない'),
                        Toggle::make('has_goshuin')
                            ->label('御朱印あり'),
                        TextInput::make('popularity')
                            ->label('人気度')
                            ->helperText('「人気順」の並び替えに使う。大きいほど上')
                            ->integer()
                            ->minValue(0)
                            ->default(0)
                            ->required(),
                    ]),
            ]);
    }

    /**
     * 住所欄の住所から緯度・経度を調べて入れるボタン（国土地理院の住所検索 API）。
     */
    private static function locateFromAddressAction(): Action
    {
        return Action::make('locateFromAddress')
            ->label('住所から取得')
            ->icon('heroicon-m-map-pin')
            ->action(function (Get $get, Set $set, Geocoder $geocoder): void {
                $address = (string) $get('address');
                if (trim($address) === '') {
                    Notification::make()->title('先に住所を入れてください')->warning()->send();

                    return;
                }

                $location = $geocoder->locate($address);
                if ($location === null) {
                    Notification::make()
                        ->title('住所から見つかりませんでした')
                        ->body('Google マップで神社を右クリックして出る数字を貼ってください')
                        ->warning()
                        ->send();

                    return;
                }

                $set('latitude', $location['latitude']);
                $set('longitude', $location['longitude']);
                Notification::make()->title('緯度・経度を入れました（保存すると反映されます）')->success()->send();
            });
    }
}
