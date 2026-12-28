<?php

declare(strict_types=1);

namespace App\Filament\Resources\Sakes\Pages;

use App\Filament\Concerns\TitlesCreatePageAsRegister;
use App\Filament\Resources\Sakes\SakeResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSake extends CreateRecord
{
    use TitlesCreatePageAsRegister;

    protected static string $resource = SakeResource::class;
}
