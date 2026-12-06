<?php

declare(strict_types=1);

namespace App\Models\Pivots;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * 神社と祭神の紐づけ。
 */
class ShrineDeity extends Pivot
{
    public $incrementing = true;

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }
}
