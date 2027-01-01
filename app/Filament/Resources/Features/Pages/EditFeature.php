<?php

declare(strict_types=1);

namespace App\Filament\Resources\Features\Pages;

use App\Filament\Resources\Features\FeatureResource;
use App\Filament\Resources\Features\Schemas\FeatureForm;
use App\Models\Feature;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\View\View;

class EditFeature extends EditRecord
{
    protected static string $resource = FeatureResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')
                ->label('記事を確認')
                ->color('gray')
                ->visible(fn (Feature $record): bool => $record->mode() !== 'auto')
                ->modalHeading('記事の確認（最後に保存した内容）')
                ->modalWidth(Width::ThreeExtraLarge)
                ->modalContent(fn (Feature $record): View => view('filament.feature-preview', [
                    'feature' => $record->load(['items.shrine.area', 'photos']),
                ]))
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('閉じる'),
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return FeatureForm::prepareForSave($data);
    }
}
