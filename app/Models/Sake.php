<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPhotos;
use Database\Factories\SakeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 産地の地酒（宮城県の浦霞 など）。都道府県ごとに、その土地で有名なお酒を紹介する。
 * 神社ごとの御神酒・おすすめ銘柄は ShrineSake で、別のもの。
 */
#[Fillable(['prefecture_id', 'name', 'brewery', 'municipality', 'description', 'shrine_id', 'shrine_note'])]
class Sake extends Model
{
    /** @use HasFactory<SakeFactory> */
    use HasFactory, HasPhotos;

    /**
     * @return BelongsTo<Prefecture, $this>
     */
    public function prefecture(): BelongsTo
    {
        return $this->belongsTo(Prefecture::class);
    }

    /**
     * ゆかりの神社（御神酒の蔵元、名前の由来 など）。県をまたぐこともある（兵庫の白鷹と伊勢の神宮）。
     *
     * @return BelongsTo<Shrine, $this>
     */
    public function shrine(): BelongsTo
    {
        return $this->belongsTo(Shrine::class);
    }
}
