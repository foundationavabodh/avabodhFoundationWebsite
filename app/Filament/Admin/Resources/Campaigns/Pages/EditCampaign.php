<?php

namespace App\Filament\Admin\Resources\Campaigns\Pages;

use App\Filament\Admin\Resources\Campaigns\CampaignResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCampaign extends EditRecord
{
    protected static string $resource = CampaignResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // A campaign that has received any donation is a financial record and
            // cannot be deleted; close it instead.
            DeleteAction::make()
                ->hidden(fn ($record) => $record->donations()->exists()),
        ];
    }
}
