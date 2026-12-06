<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Deity;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('deities:fill-slugs {--dry-run : 作る slug を表示するだけで、何も変えない}')]
#[Description('slug が空の祭神に、読みがなからローマ字の slug を入れる')]
class FillDeitySlugs extends Command
{
    public function handle(): int
    {
        $deities = Deity::query()->whereNull('slug')->orderBy('id')->get();
        $filled = 0;
        $skipped = [];

        foreach ($deities as $deity) {
            $slug = $deity->generateSlug();
            if ($slug === null) {
                $skipped[] = $deity->name;

                continue;
            }
            $this->line("{$deity->name} → {$slug}");
            if (! $this->option('dry-run')) {
                $deity->forceFill(['slug' => $slug])->save();
            }
            $filled++;
        }

        $this->info(($this->option('dry-run') ? '入れる予定: ' : '入れた: ').$filled.'件');
        if ($skipped !== []) {
            $this->warn('読みがながないので入れなかった: '.implode('、', $skipped));
        }

        return self::SUCCESS;
    }
}
