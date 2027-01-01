<?php

declare(strict_types=1);

namespace App\Filament\Resources\Features\Pages;

use App\Filament\Concerns\TitlesCreatePageAsRegister;
use App\Filament\Resources\Features\FeatureResource;
use App\Filament\Resources\Features\Schemas\FeatureForm;
use Filament\Resources\Pages\CreateRecord;

class CreateFeature extends CreateRecord
{
    use TitlesCreatePageAsRegister;

    protected static string $resource = FeatureResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // conditions は必須の列なので、手で選ぶ特集でも空の条件を入れておく
        return ['conditions' => [], ...FeatureForm::prepareForSave($data)];
    }
}
