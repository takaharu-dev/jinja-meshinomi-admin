<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasSortOrder;
use Database\Factories\ShrineGroupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * 神社のくくり（東京十社、神宮、大社、東照宮、天満宮 など）。
 */
#[Fillable(['slug', 'name', 'description', 'sort_order'])]
class ShrineGroup extends Model
{
    /** @use HasFactory<ShrineGroupFactory> */
    use HasFactory, HasSortOrder;

    /**
     * @return BelongsToMany<Shrine, $this>
     */
    public function shrines(): BelongsToMany
    {
        return $this->belongsToMany(Shrine::class)->withTimestamps();
    }
}
