<?php

namespace App\Filament\Admin\Resources\InternshipApplications\Pages;

use App\Filament\Admin\Resources\InternshipApplications\InternshipApplicationResource;
use App\Models\InternshipApplication;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListInternshipApplications extends ListRecords
{
    protected static string $resource = InternshipApplicationResource::class;

    // No header "Create" action -- applications only originate from the public
    // application form, never from the admin panel.
    protected function getHeaderActions(): array
    {
        return [
            $this->exportAction(),
        ];
    }

    /**
     * Exports exactly what the table currently shows: the active filters
     * (Internship, Status), the search box and the chosen sort order are all
     * applied, and the result is not limited to the current page.
     */
    protected function exportAction(): Action
    {
        return Action::make('exportCsv')
            ->label('Export CSV')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->action(fn (): StreamedResponse => $this->streamCsv());
    }

    protected function streamCsv(): StreamedResponse
    {
        $query = $this->getFilteredSortedTableQuery()
            ->with(['internship', 'preferredDomain']);

        $filename = 'internship-applications-'.now()->format('Y-m-d_His').'.csv';

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');

            // UTF-8 BOM so Excel reads non-English names/text correctly.
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Application ID',
                'Full Name',
                'Email',
                'Country Code',
                'Phone',
                'Applied For',
                'Preferred Domain',
                'College',
                'Address',
                'Skills',
                'Status',
                'Notes',
                'Submitted At',
            ]);

            /** @var InternshipApplication $application */
            foreach ($query->get() as $application) {
                fputcsv($out, array_map([self::class, 'safeCell'], [
                    $application->application_id,
                    $application->full_name,
                    $application->email,
                    $application->country_code,
                    $application->phone,
                    $application->internship?->title,
                    $application->preferredDomain?->name,
                    $application->college_name,
                    $application->address,
                    $application->skills,
                    $application->status?->getLabel(),
                    $application->notes,
                    $application->submitted_at?->format('Y-m-d H:i'),
                ]));
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Stops spreadsheet formula injection: a cell that starts with = + - or @
     * would be run as a formula when the CSV is opened in Excel/Sheets.
     */
    public static function safeCell(mixed $value): string
    {
        $value = (string) ($value ?? '');

        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
