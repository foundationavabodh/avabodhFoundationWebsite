<?php

namespace App\Filament\Admin\Resources\InternshipApplications\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Read-only "Application History" on the application's edit page: every submission
 * and status / remarks change, newest first, with the admin who made it. Rows are
 * written only by InternshipApplication's model events, so there are no create/edit/
 * delete actions here.
 */
class HistoriesRelationManager extends RelationManager
{
    protected static string $relationship = 'histories';

    protected static ?string $title = 'Application History';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('When')
                    ->dateTime('d M Y, h:i A'),

                TextColumn::make('from_status')
                    ->label('From')
                    ->badge()
                    ->placeholder('—'),

                TextColumn::make('to_status')
                    ->label('To')
                    ->badge(),

                TextColumn::make('remarks')
                    ->label('Remarks shown to applicant')
                    ->wrap()
                    ->limit(120)
                    ->placeholder('—'),

                TextColumn::make('changedBy.name')
                    ->label('Changed by')
                    ->placeholder('Applicant (submission)'),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated(false);
    }
}
