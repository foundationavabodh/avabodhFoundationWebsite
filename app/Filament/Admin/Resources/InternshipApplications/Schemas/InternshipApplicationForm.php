<?php

namespace App\Filament\Admin\Resources\InternshipApplications\Schemas;

use App\Enums\InternshipApplicationStatus;
use App\Models\InternshipApplication;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class InternshipApplicationForm
{
    /**
     * Applications only ever originate from the public application form (see
     * InternshipController::store()) -- there is no admin "create" page for this
     * resource. The applicant's own details are read-only; an admin edits only the
     * tracking fields: status, remarks (applicant-visible and private), interview
     * schedule and the internship dates. The applicant sees every change on their
     * account page straight away -- there is no separate publish step.
     */
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Applicant')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Placeholder::make('application_id')
                            ->label('Application ID')
                            ->content(fn (?InternshipApplication $record) => $record?->application_id ?? '—'),

                        Placeholder::make('internship')
                            ->label('Applied For')
                            ->content(fn (?InternshipApplication $record) => $record?->internship?->title ?? '—'),

                        Placeholder::make('full_name')
                            ->label('Full Name')
                            ->content(fn (?InternshipApplication $record) => $record?->full_name ?? '—'),

                        Placeholder::make('email')
                            ->label('Email')
                            ->content(fn (?InternshipApplication $record) => $record
                                ? $record->email.($record->email_verified_at ? ' (verified)' : ' (not verified)')
                                : '—'),

                        Placeholder::make('phone')
                            ->label('Phone')
                            ->content(fn (?InternshipApplication $record) => $record
                                ? trim(($record->country_code ?? '').' '.($record->phone ?? ''))
                                : '—'),

                        Placeholder::make('applicant_login')
                            ->label('Applicant Login')
                            ->content(fn (?InternshipApplication $record) => $record?->applicant_id
                                ? 'Linked to account '.$record->applicant?->email
                                : 'Not linked to an applicant account (use "Reset applicant login" above)'),

                        Placeholder::make('preferred_domain')
                            ->label('Preferred Domain')
                            ->content(fn (?InternshipApplication $record) => $record?->preferredDomain?->name ?? '—'),

                        Placeholder::make('college_name')
                            ->label('College / Institution')
                            ->content(fn (?InternshipApplication $record) => $record?->college_name ?? '—'),

                        Placeholder::make('address')
                            ->label('Address')
                            ->content(fn (?InternshipApplication $record) => $record?->address ?? '—')
                            ->columnSpanFull(),

                        Placeholder::make('skills')
                            ->label('Skills')
                            ->content(fn (?InternshipApplication $record) => $record?->skills ?? '—')
                            ->columnSpanFull(),

                        Placeholder::make('submitted_at')
                            ->label('Submitted At')
                            ->content(fn (?InternshipApplication $record) => $record?->submitted_at?->format('d M Y, h:i A') ?? '—'),

                        Placeholder::make('status_updated_at')
                            ->label('Status Last Updated')
                            ->content(fn (?InternshipApplication $record) => $record?->status_updated_at?->format('d M Y, h:i A') ?? '—'),
                    ]),

                Section::make('Status & Remarks')
                    ->columns(1)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('status')
                            ->options(InternshipApplicationStatus::class)
                            ->required()
                            ->native(false)
                            ->live()
                            ->helperText('Shown to the applicant on their account page as soon as you save.'),

                        Textarea::make('applicant_remarks')
                            ->label('Remarks for the applicant')
                            ->rows(3)
                            ->maxLength(2000)
                            ->helperText('VISIBLE to the applicant on their account page.'),

                        Textarea::make('notes')
                            ->label('Private internal notes')
                            ->rows(4)
                            ->maxLength(5000)
                            ->helperText('Admins only -- never shown to the applicant.'),
                    ]),

                Section::make('Interview Schedule')
                    ->description('Everything here is visible to the applicant.')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        DateTimePicker::make('interview_at')
                            ->label('Interview date & time')
                            ->native(false)
                            ->seconds(false)
                            ->required(fn (Get $get): bool => $get('status') === InternshipApplicationStatus::InterviewScheduled->value
                                || $get('status') === InternshipApplicationStatus::InterviewScheduled),

                        Select::make('interview_mode')
                            ->label('Mode')
                            ->options(InternshipApplication::INTERVIEW_MODES)
                            ->native(false),

                        Textarea::make('interview_details')
                            ->label('Venue / meeting link / instructions')
                            ->rows(3)
                            ->maxLength(2000)
                            ->columnSpanFull(),
                    ]),

                Section::make('Internship Dates')
                    ->description('Visible to the applicant once set.')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        DatePicker::make('joining_date')
                            ->label('Joining date')
                            ->native(false),

                        DatePicker::make('completion_date')
                            ->label('Completion date')
                            ->native(false)
                            ->afterOrEqual('joining_date'),
                    ]),
            ]);
    }
}
