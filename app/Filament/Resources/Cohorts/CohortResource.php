<?php

namespace App\Filament\Resources\Cohorts;

use App\Filament\Resources\Cohorts\Pages\CreateCohort;
use App\Filament\Resources\Cohorts\Pages\EditCohort;
use App\Filament\Resources\Cohorts\Pages\ListCohorts;
use App\Models\Cohort;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Sponsored groups: a partner pays, learners join with the code, the partner follows the report link. */
class CohortResource extends Resource
{
    protected static ?string $model = Cohort::class;

    protected static string|UnitEnum|null $navigationGroup = 'Sales';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Sponsored cohorts';

    protected static ?string $modelLabel = 'sponsored cohort';

    protected static ?string $pluralModelLabel = 'Sponsored cohorts';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->required()->maxLength(160)->helperText('Shown to learners and on the report, e.g. "Herat women, spring group".'),
            TextInput::make('partner')->label('Partner / sponsor')->maxLength(160),
            TextInput::make('code')->label('Join code')->maxLength(40)->unique(ignoreRecord: true)
                ->dehydrateStateUsing(fn ($state) => filled($state) ? strtoupper(trim($state)) : null)
                ->helperText('Learners enter this at /join. Leave empty to make one.'),
            TextInput::make('seats')->numeric()->integer()->minValue(1)->helperText('Empty = no limit.'),
            Select::make('courses')->relationship('courses', 'title')->multiple()->preload()->searchable()->columnSpanFull()
                ->helperText('Everyone who joins gets these courses free. Teachers are not paid automatically for cohort seats.'),
            DateTimePicker::make('expires_at')->label('Joining closes')->helperText('Empty = stays open.'),
            Toggle::make('is_active')->label('Open for joining')->default(true),
            Textarea::make('notes')->rows(3)->columnSpanFull()->helperText('Only admins see this.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('users'))
            ->columns([
                TextColumn::make('name')->searchable()->wrap(),
                TextColumn::make('partner')->placeholder('—')->searchable(),
                TextColumn::make('code')->copyable(),
                TextColumn::make('users_count')->label('Joined')->formatStateUsing(fn ($state, $record) => $state.($record->seats ? ' / '.$record->seats : '')),
                IconColumn::make('is_active')->label('Open')->boolean(),
                TextColumn::make('expires_at')->dateTime()->placeholder('—'),
            ])
            ->recordActions([
                Action::make('report')->label('Partner report')->icon('heroicon-m-chart-bar')->color('gray')
                    ->url(fn ($record) => $record->reportUrl())->openUrlInNewTab(),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCohorts::route('/'),
            'create' => CreateCohort::route('/create'),
            'edit' => EditCohort::route('/{record}/edit'),
        ];
    }
}
