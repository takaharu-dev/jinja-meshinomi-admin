<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\LocalGovernmentCode;
use Database\Factories\PrefectureFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 都道府県（東京都、神奈川県 など）。URL の1段目（/tokyo/…）になる。都道府県コードの順に並べる。
 */
#[Fillable(['code', 'slug', 'label'])]
class Prefecture extends Model
{
    /** @use HasFactory<PrefectureFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        // コードが空なら、都道府県名から入れる
        static::saving(function (Prefecture $prefecture): void {
            if (blank($prefecture->code)) {
                $prefecture->code = LocalGovernmentCode::prefecture((string) $prefecture->label);
            }
        });
    }

    /**
     * 都道府県コードの順（コードがないものは最後）。
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderByRaw('code IS NULL')->orderBy('code')->orderBy('id');
    }

    /**
     * 本体の都道府県の一覧ページの URL のパス（例：/kyoto）。
     */
    public function publicPath(): string
    {
        return '/'.$this->slug;
    }

    /**
     * 本体の都道府県の一覧ページの URL（例：https://jinja-meshinomi.com/kyoto）。
     */
    public function publicUrl(): string
    {
        return config('admin.site_url').$this->publicPath();
    }

    /**
     * @return HasMany<Area, $this>
     */
    public function areas(): HasMany
    {
        return $this->hasMany(Area::class);
    }

    /**
     * この都道府県の地酒。
     *
     * @return HasMany<Sake, $this>
     */
    public function sakes(): HasMany
    {
        return $this->hasMany(Sake::class);
    }
}
