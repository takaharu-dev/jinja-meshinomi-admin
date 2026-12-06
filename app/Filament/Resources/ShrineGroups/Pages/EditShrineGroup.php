<?php

declare(strict_types=1);

namespace App\Filament\Resources\ShrineGroups\Pages;

use App\Filament\Resources\ShrineGroups\ShrineGroupResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditShrineGroup extends EditRecord
{
    protected static string $resource = ShrineGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
