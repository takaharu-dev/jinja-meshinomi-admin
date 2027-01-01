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
        // conditions・lead は必須の列なので、使わない書き方でも空の値を入れておく
        return ['conditions' => [], 'lead' => '', ...FeatureForm::prepareForSave($data)];
    }
}
