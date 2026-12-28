<?php

declare(strict_types=1);

namespace App\Filament\Resources\Sakes\Pages;

use App\Filament\Resources\Sakes\SakeResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSake extends EditRecord
{
    protected static string $resource = SakeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
