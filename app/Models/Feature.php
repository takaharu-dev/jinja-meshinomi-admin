<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPhotos;
use App\Models\Concerns\HasSortOrder;
use Database\Factories\FeatureFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 特集。書き方は3つ。
 *
 * - 条件で自動：conditions（本体の /api/shrines と同じ検索条件）に当てはまる神社を並べる
 * - 手で選ぶ（is_curated）：選んだ神社（items）を、神社ごとの文章と一緒に並べる
 * - 自由に書く（is_article）：content に書いた記事を出す。写真・神社カードなどは App\Support\FeatureArticle::BLOCKS
 *
 * conditions の形：{"worry": "career", "area": "minato", "k": ["solo"], "q": "神楽坂"}（どれも省略可）
 */
#[Fillable(['slug', 'title', 'is_numbered', 'summary', 'lead', 'is_curated', 'is_article', 'content', 'closing', 'meta_description', 'conditions', 'sort_order', 'is_published'])]
class Feature extends Model
{
    /** @use HasFactory<FeatureFactory> */
    use HasFactory, HasPhotos, HasSortOrder;

    /**
     * conditions の k（こだわり）に入れられる値。本体の backend/data.go の kodawaris と揃える。
     *
     * @var array<string, string>
     */
    public const array KODAWARI = [
        'goshuin' => '御朱印あり',
        'near-station' => '駅から徒歩5分以内',
        'sake' => '日本酒が飲めるお店あり',
        'solo' => '一人でも入りやすいお店',
    ];

    /** conditions に入れられるキー */
    public const array CONDITION_KEYS = ['worry', 'area', 'k', 'q'];

    /**
     * 空の条件を取り除き、本体の検索条件の形（{"worry": "career", "k": ["solo"]} など）にそろえる。
     *
     * @param  array<string, mixed>  $conditions
     * @return array<string, string|list<string>>
     */
    public static function normalizeConditions(array $conditions): array
    {
        $normalized = [];

        foreach (self::CONDITION_KEYS as $key) {
            $value = $conditions[$key] ?? null;

            if ($key === 'k') {
                $value = array_values(array_intersect(array_keys(self::KODAWARI), (array) $value));
                if ($value !== []) {
                    $normalized[$key] = $value;
                }

                continue;
            }

            $value = is_string($value) ? trim($value) : null;
            if ($value !== null && $value !== '') {
                $normalized[$key] = $value;
            }
        }

        return $normalized;
    }

    protected function casts(): array
    {
        return [
            'is_numbered' => 'boolean',
            'is_curated' => 'boolean',
            'is_article' => 'boolean',
            'content' => 'array',
            'is_published' => 'boolean',
        ];
    }

    /**
     * 条件が空のときも {} で保存する（[] だと本体の Go がオブジェクトとして読めない）。
     *
     * @return Attribute<array<string, mixed>, array<string, mixed>>
     */
    protected function conditions(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): array => $value === null ? [] : (array) json_decode($value, true),
            set: fn (?array $value): string => json_encode((object) ($value ?? []), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        );
    }

    /** 書き方（管理画面の選択肢） */
    public function mode(): string
    {
        return match (true) {
            $this->is_article => 'article',
            $this->is_curated => 'pick',
            default => 'auto',
        };
    }

    /**
     * 手で選んだ神社（並べた順）。
     *
     * @return HasMany<FeatureShrine, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(FeatureShrine::class)->ordered();
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * 表示用のタイトル。is_numbered のときは %d に件数を入れる（例：仕事でモヤモヤした日に行きたい神社5選）。
     */
    public function displayTitle(int $count): string
    {
        return $this->is_numbered ? sprintf($this->title, $count) : $this->title;
    }
}
