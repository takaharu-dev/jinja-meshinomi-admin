<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasSortOrder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 手で選ぶ特集に並べる神社1社と、その神社について書いた文章。
 */
#[Table('feature_shrine')]
#[Fillable(['feature_id', 'shrine_id', 'heading', 'body', 'difficulty', 'sort_order'])]
class FeatureShrine extends Model
{
    use HasSortOrder;

    /**
     * きつさ（difficulty）に入れられる値。
     *
     * @var array<int, string>
     */
    public const array DIFFICULTIES = [
        1 => '★ 気軽に行ける',
        2 => '★★ 少し歩く',
        3 => '★★★ しっかり登る',
    ];

    /**
     * @return BelongsTo<Feature, $this>
     */
    public function feature(): BelongsTo
    {
        return $this->belongsTo(Feature::class);
    }

    /**
     * @return BelongsTo<Shrine, $this>
     */
    public function shrine(): BelongsTo
    {
        return $this->belongsTo(Shrine::class);
    }

    protected function casts(): array
    {
        return [
            'difficulty' => 'integer',
            'sort_order' => 'integer',
        ];
    }
}
