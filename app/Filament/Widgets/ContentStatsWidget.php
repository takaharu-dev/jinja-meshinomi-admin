<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Resources\Deities\DeityResource;
use App\Filament\Resources\Prefectures\PrefectureResource;
use App\Filament\Resources\Shops\ShopResource;
use App\Filament\Resources\Shrines\ShrineResource;
use App\Filament\Resources\Worries\WorryResource;
use App\Models\Deity;
use App\Models\Prefecture;
use App\Models\Shop;
use App\Models\Shrine;
use App\Models\ShrineSake;
use App\Models\Worry;
use App\Support\LocalGovernmentCode;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * ダッシュボードの「登録の状況」。神社・悩み・祭神・お店・日本酒などの数を並べる。押すとその一覧を開く。
 */
class ContentStatsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = -10;

    protected ?string $heading = '登録の状況';

    protected int|array|null $columns = 3;

    /**
     * @return list<Stat>
     */
    protected function getStats(): array
    {
        $shrines = Shrine::query()->count();
        $published = Shrine::query()->where('is_published', true)->count();
        $prefectures = Prefecture::query()->whereHas('areas.shrines')->count();
        $brands = ShrineSake::query()
            ->whereNotNull('recommended_brand')->where('recommended_brand', '<>', '')
            ->distinct()->count('recommended_brand');

        return [
            Stat::make('神社', number_format($shrines).'社')
                ->description('公開中 '.number_format($published).'社 ／ 非公開 '.number_format($shrines - $published).'社')
                ->icon('heroicon-o-building-library')
                ->url(ShrineResource::getUrl('index')),
            Stat::make('都道府県', $prefectures.' / '.count(LocalGovernmentCode::PREFECTURES))
                ->description('神社を登録した都道府県')
                ->icon('heroicon-o-map')
                ->url(PrefectureResource::getUrl('index')),
            Stat::make('悩み', number_format(Worry::query()->count()).'個')
                ->description('神社を探すときの悩み')
                ->icon('heroicon-o-heart')
                ->url(WorryResource::getUrl('index')),
            Stat::make('祭神', number_format(Deity::query()->count()).'柱')
                ->description('神社に祀られている神様')
                ->icon('heroicon-o-sparkles')
                ->url(DeityResource::getUrl('index')),
            Stat::make('お店', number_format(Shop::query()->count()).'軒')
                ->description('日本酒が飲めるお店 '.number_format(Shop::query()->where('has_sake', true)->count()).'軒')
                ->icon('heroicon-o-building-storefront')
                ->url(ShopResource::getUrl('index')),
            Stat::make('日本酒', number_format($brands).'銘柄')
                ->description('御神酒のある神社 '.number_format(ShrineSake::query()->where('has_omiki', true)->count()).'社')
                ->icon('heroicon-o-beaker')
                ->url(ShrineResource::getUrl('index')),
        ];
    }
}
