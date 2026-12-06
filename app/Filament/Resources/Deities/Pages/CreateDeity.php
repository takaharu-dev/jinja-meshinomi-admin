<?php

declare(strict_types=1);

namespace App\Filament\Resources\Deities\Pages;

use App\Filament\Concerns\TitlesCreatePageAsRegister;
use App\Filament\Resources\Deities\DeityResource;
use Filament\Resources\Pages\CreateRecord;

class CreateDeity extends CreateRecord
{
    use TitlesCreatePageAsRegister;

    protected static string $resource = DeityResource::class;
}
