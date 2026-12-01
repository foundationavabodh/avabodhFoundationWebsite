<?php

namespace App\Filament\Admin\Resources\Donations;

use App\Enums\DonationStatus;
use App\Filament\Admin\Resources\Donations\Pages\ListDonations;
use App\Filament\Admin\Resources\Donations\Tables\DonationsTable;
use App\Models\Donation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/**
 * Read-only ledger of donations. They are created by the checkout and updated by the
 * payment gateway, never edited by hand.
 */
class DonationResource extends Resource
{
    protected static ?string $model = Donation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $navigationLabel = 'Donations';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        try {
            $count = Donation::query()->where('status', DonationStatus::Success->value)->count();
        } catch (\Throwable) {
            return null; // tables not migrated yet
        }

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'success';
    }

    public static function table(Table $table): Table
    {
        return DonationsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDonations::route('/'),
        ];
    }
}
