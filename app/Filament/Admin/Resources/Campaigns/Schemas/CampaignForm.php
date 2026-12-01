<?php

namespace App\Filament\Admin\Resources\Campaigns\Schemas;

use App\Enums\CampaignStatus;
use App\Support\Money;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class CampaignForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Campaign story')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (string $operation, ?string $state, Set $set) {
                                if ($operation === 'create') {
                                    $set('slug', Str::slug($state));
                                }
                            }),

                        TextInput::make('slug')
                            ->required()
                            ->maxLength(120)
                            ->unique(ignoreRecord: true)
                            ->alphaDash()
                            ->helperText('Public URL: /campaigns/<slug>. Auto-filled from the title.'),

                        Textarea::make('short_description')
                            ->maxLength(500)
                            ->rows(3)
                            ->columnSpanFull()
                            ->helperText('One or two lines shown on campaign cards and under the title (max 500 characters).'),

                        RichEditor::make('description')
                            ->columnSpanFull()
                            ->helperText('The campaign story: who it helps, why it matters, and how the money will be used.'),

                        FileUpload::make('cover_image')
                            ->image()
                            ->disk('public')
                            ->directory('campaigns')
                            ->visibility('public')
                            ->imageEditor()
                            ->columnSpanFull(),
                    ]),

                Section::make('Goal & status')
                    ->columns(2)
                    ->schema([
                        TextInput::make('goal_amount_paise')
                            ->label('Goal amount (₹)')
                            ->required()
                            ->numeric()
                            ->minValue(1)
                            ->prefix('₹')
                            // Stored in paise, edited in rupees.
                            ->formatStateUsing(fn ($state) => $state === null ? null : $state / 100)
                            ->dehydrateStateUsing(fn ($state) => Money::toPaise($state))
                            ->helperText('The target. Once this much is raised the campaign closes automatically (unless overfunding is on).'),

                        TextInput::make('raised_amount_paise')
                            ->label('Raised so far (₹)')
                            ->disabled()
                            ->dehydrated(false)
                            ->visibleOn('edit')
                            ->formatStateUsing(fn ($state) => number_format(((int) $state) / 100, 2))
                            ->helperText('Updated automatically from confirmed payments only.'),

                        Select::make('status')
                            ->options(CampaignStatus::class)
                            ->default(CampaignStatus::Draft)
                            ->required()
                            ->native(false)
                            ->helperText('Draft is hidden from the public. Active accepts donations. Capped is set automatically when the goal is reached.'),

                        Toggle::make('allow_overfunding')
                            ->label('Allow overfunding')
                            ->default(false)
                            ->helperText('OFF (recommended): the campaign closes at exactly 100% and donations above the remaining amount are refused. ON: donations continue past the goal.'),

                        DateTimePicker::make('end_date')
                            ->native(false)
                            ->label('Deadline (optional)')
                            ->helperText('Donations stop after this date and time.'),
                    ]),
            ]);
    }
}
