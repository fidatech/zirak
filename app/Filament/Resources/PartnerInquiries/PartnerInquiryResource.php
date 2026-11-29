<?php

namespace App\Filament\Resources\PartnerInquiries;

use App\Filament\Resources\PartnerInquiries\Pages\ListPartnerInquiries;
use App\Models\PartnerInquiry;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Messages from the "For organizations" page. Read, answer by email, then mark as answered. */
class PartnerInquiryResource extends Resource
{
    protected static ?string $model = PartnerInquiry::class;

    protected static string|UnitEnum|null $navigationGroup = 'Sales';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Partner enquiries';

    protected static ?string $modelLabel = 'partner enquiry';

    protected static ?string $pluralModelLabel = 'Partner enquiries';

    protected static ?string $slug = 'partner-enquiries';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $open = PartnerInquiry::whereNull('handled_at')->count();

        return $open ? (string) $open : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Received')->dateTime()->sortable(),
                TextColumn::make('organization')->searchable()->wrap(),
                TextColumn::make('name')->searchable(),
                TextColumn::make('email')->copyable(),
                TextColumn::make('phone')->placeholder('—')->toggleable(),
                TextColumn::make('message')->wrap()->limit(300),
                IconColumn::make('handled_at')->label('Answered')->boolean()->getStateUsing(fn ($record) => $record->handled_at !== null),
            ])
            ->recordActions([
                Action::make('handled')->label('Mark answered')->icon('heroicon-m-check')->color('gray')
                    ->visible(fn ($record) => $record->handled_at === null)
                    ->action(fn ($record) => $record->update(['handled_at' => now()])),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListPartnerInquiries::route('/')];
    }
}
