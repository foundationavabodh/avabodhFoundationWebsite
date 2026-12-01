<?php

namespace App\Filament\Admin\Resources\InternshipApplications\Tables;

use App\Enums\InternshipApplicationStatus;
use App\Models\Applicant;
use App\Models\Internship;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Collection;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class InternshipApplicationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('application_id')
                    ->label('Application ID')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                // One search box matches name, email, mobile number and (via the
                // Application ID column above) the application ID.
                TextColumn::make('full_name')
                    ->label('Applicant')
                    ->searchable(['full_name', 'email', 'phone'])
                    ->sortable()
                    ->description(fn ($record) => $record->email),

                TextColumn::make('phone')
                    ->label('Mobile')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('internship.title')
                    ->label('Applied For')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('status')
                    ->badge()
                    ->sortable(),

                TextColumn::make('status_updated_at')
                    ->label('Status Updated')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('interview_at')
                    ->label('Interview')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('submitted_at')
                    ->dateTime()
                    ->sortable(),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('submitted_at', 'desc')
            ->filters([
                SelectFilter::make('internship_id')
                    ->label('Internship')
                    ->options(fn () => Internship::query()->orderBy('title')->pluck('title', 'id')),

                SelectFilter::make('status')
                    ->options(InternshipApplicationStatus::class),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('View / Update'),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    // One-time fix for applications that existed before applicant login:
                    // sets each selected applicant's login to the mobile number on their
                    // application and links the application to that account. When several
                    // selected applications share an email, the newest one's mobile wins.
                    BulkAction::make('resetApplicantLogins')
                        ->label('Reset applicant login')
                        ->icon('heroicon-o-key')
                        ->color('gray')
                        ->requiresConfirmation()
                        ->modalHeading('Reset applicant login for the selected applications?')
                        ->modalDescription('Each applicant\'s login becomes their email + the mobile number on their application. Any earlier mobile number stops working.')
                        ->deselectRecordsAfterCompletion()
                        ->action(function (Collection $records): void {
                            $done = 0;
                            $skipped = 0;

                            foreach ($records->sortBy('id') as $application) {
                                if (blank($application->email) || strlen(Applicant::passwordFromPhone($application->phone)) < 6) {
                                    $skipped++;

                                    continue;
                                }

                                Applicant::resetLoginFromApplication($application);
                                $done++;
                            }

                            Notification::make()
                                ->title("Login reset for {$done} application(s)")
                                ->body($skipped ? "{$skipped} skipped (missing email or invalid mobile number)." : 'Applicants can now log in with email + mobile number.')
                                ->success()
                                ->send();
                        }),

                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
