<?php

namespace App\Filament\Admin\Resources\InternshipApplications\Pages;

use App\Filament\Admin\Resources\InternshipApplications\InternshipApplicationResource;
use App\Models\Applicant;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditInternshipApplication extends EditRecord
{
    protected static string $resource = InternshipApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // For an applicant locked out of (or never linked to) their account -- e.g. a
            // second application with a different mobile number, or a changed number.
            // Makes THIS application's mobile number the account's login again.
            Action::make('resetApplicantLogin')
                ->label('Reset applicant login')
                ->icon('heroicon-o-key')
                ->color('gray')
                ->requiresConfirmation()
                ->modalHeading('Reset applicant login?')
                ->modalDescription(fn (): string => 'The login for '.$this->getRecord()->email.' will be set to this application\'s mobile number ('.$this->getRecord()->phone.'), and this application will be linked to that account. Any earlier mobile number stops working.')
                ->action(function (): void {
                    Applicant::resetLoginFromApplication($this->getRecord());

                    Notification::make()
                        ->title('Applicant login reset')
                        ->body('They can now log in with their email and this application\'s mobile number.')
                        ->success()
                        ->send();
                }),

            DeleteAction::make(),
        ];
    }
}
