<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\AreaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 市区町村（港区、武蔵野市、鎌倉市 など。管理画面・本体の「エリア」）。URL の2段目（/tokyo/minato/…）になる。
 * 市区町村コードの順に並べる。
 */
#[Fillable(['prefecture_id', 'code', 'slug', 'label', 'sort_order'])]
class Area extends Model
{
    /** @use HasFactory<AreaFactory> */
    use HasFactory;

    /**
     * 市区町村コードの順（コードがないものは最後）。
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderByRaw('code IS NULL')->orderBy('code')->orderBy('id');
    }

    /**
     * @return BelongsTo<Prefecture, $this>
     */
    public function prefecture(): BelongsTo
    {
        return $this->belongsTo(Prefecture::class);
    }

    /**
     * 本体の URL に使う市区町村の slug（例：kyoto-kamigyo → kamigyo）。
     * 本体（jinja-meshinomi の backend/paths.go の buildAreaPrefs）と同じ決まりで作る：
     * slug の頭に「都道府県の slug-」が付いていれば外す。外すと同じ都道府県の別のエリアの slug と同じになるとき、
     * 残りが空や「city」（oita-city など）のときは、元の slug のまま使う。
     */
    public function citySlug(): string
    {
        $prefix = $this->prefecture->slug.'-';
        if (! str_starts_with($this->slug, $prefix)) {
            return $this->slug;
        }
        $short = substr($this->slug, strlen($prefix));
        if ($short === '' || $short === 'city') {
            return $this->slug;
        }
        $taken = static::query()->where('prefecture_id', $this->prefecture_id)->where('slug', $short)->exists();

        return $taken ? $this->slug : $short;
    }

    /**
     * 本体の市区町村の一覧ページの URL のパス（例：/kyoto/kamigyo）。
     */
    public function publicPath(): string
    {
        return $this->prefecture->publicPath().'/'.$this->citySlug();
    }

    /**
     * 本体の市区町村の一覧ページの URL（例：https://jinja-meshinomi.com/kyoto/kamigyo）。
     */
    public function publicUrl(): string
    {
        return config('admin.site_url').$this->publicPath();
    }

    /**
     * @return HasMany<Station, $this>
     */
    public function stations(): HasMany
    {
        return $this->hasMany(Station::class);
    }

    /**
     * @return HasMany<Shrine, $this>
     */
    public function shrines(): HasMany
    {
        return $this->hasMany(Shrine::class);
    }
}
