<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Pivots\ShrineDeity;
use Database\Factories\DeityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * 祭神（神社に祀られている神様。天照大御神、菅原道真公 など）。
 *
 * @property ShrineDeity $pivot
 */
#[Fillable(['name', 'kana'])]
class Deity extends Model
{
    /** @use HasFactory<DeityFactory> */
    use HasFactory;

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
}
