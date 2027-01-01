<?php

declare(strict_types=1);

namespace App\Support;

use App\Filament\RichEditor\LevelsBlock;
use App\Filament\RichEditor\PhotoBlock;
use App\Filament\RichEditor\SakeBlock;
use App\Filament\RichEditor\ShrineBlock;
use App\Models\Feature;
use App\Models\FeatureShrine;

/** 「自由に書く」特集の本文（features.content。TipTap の JSON） */
final class FeatureArticle
{
    /** 記事に差し込める部品。本体の backend/article.go が読む id と揃える */
    public const array BLOCKS = [PhotoBlock::class, ShrineBlock::class, SakeBlock::class, LevelsBlock::class];

    /**
     * 「手で選ぶ」で書いた内容（導入文・神社ごとの文章・締めの文章）を、記事の本文にする。
     *
     * @return array<string, mixed>
     */
    public static function fromCurated(Feature $feature): array
    {
        $items = $feature->items()->with('shrine')->get();
        $nodes = self::paragraphs($feature->lead);

        $levels = $items->filter(fn (FeatureShrine $item): bool => $item->difficulty !== null);
        if ($levels->isNotEmpty()) {
            $nodes[] = self::heading('きつさで選ぶ');
            $nodes[] = self::block('levels', ['items' => $levels
                ->map(fn (FeatureShrine $item): array => ['shrine_id' => $item->shrine_id, 'difficulty' => $item->difficulty])
                ->values()->all()]);
        }

        foreach ($items->values() as $i => $item) {
            $nodes[] = self::heading(($i + 1).'. '.$item->shrine->name.(filled($item->heading) ? '｜'.$item->heading : ''));
            array_push($nodes, ...self::paragraphs($item->body));
            $nodes[] = self::block('shrine', ['shrine_id' => $item->shrine_id]);
        }

        if (filled($feature->closing)) {
            $nodes[] = self::heading('帰りの一杯まで');
            array_push($nodes, ...self::paragraphs($feature->closing));
        }

        return ['type' => 'doc', 'content' => $nodes];
    }

    /**
     * 何も書かれていないか（空の段落だけの本文も「書かれていない」とみなす）。
     *
     * @param  array<string, mixed>|null  $content
     */
    public static function isBlank(?array $content): bool
    {
        foreach ($content['content'] ?? [] as $node) {
            if (($node['type'] ?? null) !== 'paragraph' || ! empty($node['content'])) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function paragraphs(?string $text): array
    {
        $nodes = [];
        foreach (preg_split('/\R\s*\R/u', trim((string) $text)) ?: [] as $paragraph) {
            $content = [];
            foreach (preg_split('/\R/u', trim($paragraph)) ?: [] as $i => $line) {
                if ($i > 0) {
                    $content[] = ['type' => 'hardBreak'];
                }
                if ($line !== '') {
                    $content[] = ['type' => 'text', 'text' => $line];
                }
            }
            if ($content !== []) {
                $nodes[] = ['type' => 'paragraph', 'content' => $content];
            }
        }

        return $nodes;
    }

    /**
     * @return array<string, mixed>
     */
    private static function heading(string $text): array
    {
        return ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => $text]]];
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    private static function block(string $id, array $config): array
    {
        return ['type' => 'customBlock', 'attrs' => ['id' => $id, 'config' => $config]];
    }
}
