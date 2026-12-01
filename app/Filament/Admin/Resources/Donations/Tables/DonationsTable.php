<?php

namespace App\Filament\Admin\Resources\Donations\Tables;

use App\Enums\DonationStatus;
use App\Support\Money;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class DonationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('Date')
                    ->dateTime()
                    ->sortable(),

                TextColumn::make('receipt_number')
                    ->label('Receipt no.')
                    ->searchable()
                    ->placeholder('-'),

                TextColumn::make('campaign.title')
                    ->label('Campaign')
                    ->searchable()
                    ->wrap(),

                TextColumn::make('donor_name')
                    ->label('Donor')
                    ->searchable()
                    ->description(fn ($record) => $record->donor_email),

                TextColumn::make('amount_paise')
                    ->label('Amount')
                    ->formatStateUsing(fn ($state) => Money::inr($state, true))
                    ->sortable(),

                TextColumn::make('payment_mode')
                    ->label('Mode')
                    ->badge()
                    ->placeholder('-'),

                TextColumn::make('status')
                    ->badge()
                    ->sortable(),

                IconColumn::make('exceeded_cap')
                    ->label('Over cap')
                    ->boolean()
                    ->trueColor('danger')
                    ->falseColor('gray')
                    ->tooltip('This payment arrived after the campaign goal was already met. Handle the surplus as per the Terms & Conditions.'),

                IconColumn::make('needs_80g')
                    ->label('80G')
                    ->boolean()
                    ->toggleable(),

                TextColumn::make('donor_phone')
                    ->label('Mobile')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('masked_pan')
                    ->label('PAN')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('gateway_payment_id')
                    ->label('Payment ID')
                    ->searchable()
                    ->copyable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('paid_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options(DonationStatus::class)
                    ->default(DonationStatus::Success->value),

                SelectFilter::make('campaign_id')
                    ->label('Campaign')
                    ->relationship('campaign', 'title'),

                TernaryFilter::make('exceeded_cap')
                    ->label('Over cap'),
            ]);
    }
}
