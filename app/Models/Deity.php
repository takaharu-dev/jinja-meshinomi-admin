<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPhotos;
use App\Models\Pivots\ShrineDeity;
use App\Support\KanaRomaji;
use Database\Factories\DeityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * 祭神（神社に祀られている神様。天照大御神、菅原道真公 など）。
 * 本体の祭神ページ（/deities/{slug}）に、紹介文・別名・神話・ご利益（悩み）・写真を出す。
 *
 * @property ShrineDeity $pivot
 */
#[Fillable(['name', 'slug', 'kana', 'summary', 'aliases', 'description', 'myth'])]
class Deity extends Model
{
    /** @use HasFactory<DeityFactory> */
    use HasFactory, HasPhotos;

    protected static function booted(): void
    {
        // slug が空なら読みがなから作る（本体の祭神ページの URL になる）
        static::saving(function (Deity $deity): void {
            if (blank($deity->slug)) {
                $deity->slug = $deity->generateSlug();
            }
        });
    }

    /**
     * 読みがなからローマ字の slug を作る。ほかの祭神と重なったら -2, -3 … を付ける。
     * 読みがながない（またはローマ字にできない）なら null。
     */
    public function generateSlug(): ?string
    {
        $base = KanaRomaji::convert((string) $this->kana);
        if ($base === '') {
            return null;
        }

        $slug = $base;
        for ($i = 2; static::query()->where('slug', $slug)->whereKeyNot($this->getKey())->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    /**
     * @return BelongsToMany<Shrine, $this, ShrineDeity>
     */
    public function shrines(): BelongsToMany
    {
        return $this->belongsToMany(Shrine::class, 'shrine_deity')
            ->using(ShrineDeity::class)
            ->withPivot('sort_order')
            ->withTimestamps();
    }

    /**
     * ご利益。本体の祭神ページから、その悩みの神社の一覧へリンクする。
     *
     * @return BelongsToMany<Worry, $this>
     */
    public function worries(): BelongsToMany
    {
        return $this->belongsToMany(Worry::class)->withTimestamps()->orderBy('worries.sort_order');
    }
}
