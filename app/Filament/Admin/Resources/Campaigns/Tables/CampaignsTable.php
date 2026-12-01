<?php

namespace App\Filament\Admin\Resources\Campaigns\Tables;

use App\Enums\CampaignStatus;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CampaignsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('status')
                    ->badge()
                    ->sortable(),

                TextColumn::make('goal_amount_paise')
                    ->label('Goal')
                    ->formatStateUsing(fn ($state) => Money::inr($state))
                    ->sortable(),

                TextColumn::make('raised_amount_paise')
                    ->label('Raised')
                    ->formatStateUsing(fn ($state) => Money::inr($state))
                    ->sortable(),

                TextColumn::make('funded')
                    ->label('Funded')
                    ->state(fn ($record) => $record->percentage_funded.'%'),

                IconColumn::make('allow_overfunding')
                    ->label('Overfunding')
                    ->boolean(),

                TextColumn::make('end_date')
                    ->dateTime()
                    ->placeholder('No deadline')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options(CampaignStatus::class),
            ])
            ->recordActions([
                Action::make('view_site')
                    ->label('View on site')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn ($record) => route('campaigns.show', $record))
                    ->openUrlInNewTab()
                    ->hidden(fn ($record) => $record->status === CampaignStatus::Draft),
                EditAction::make(),
                DeleteAction::make()
                    ->hidden(fn ($record) => $record->donations()->exists()),
            ]);
    }
}
