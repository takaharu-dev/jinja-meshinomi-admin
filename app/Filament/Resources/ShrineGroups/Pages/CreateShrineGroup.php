<?php

declare(strict_types=1);

namespace App\Filament\Resources\ShrineGroups\Pages;

use App\Filament\Concerns\TitlesCreatePageAsRegister;
use App\Filament\Resources\ShrineGroups\ShrineGroupResource;
use Filament\Resources\Pages\CreateRecord;

class CreateShrineGroup extends CreateRecord
{
    use TitlesCreatePageAsRegister;

    protected static string $resource = ShrineGroupResource::class;
}
