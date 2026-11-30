<?php

namespace App\Filament\Resources\CommunityMessages;

use App\Filament\Resources\CommunityMessages\Pages\ListCommunityMessages;
use App\Models\CommunityMessage;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use UnitEnum;

/** Everything said in the class communities: reported messages first. Hide a message, or ban its writer. */
class CommunityMessageResource extends Resource
{
    protected static ?string $model = CommunityMessage::class;

    protected static string|UnitEnum|null $navigationGroup = 'People';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Community messages';

    protected static ?string $modelLabel = 'community message';

    protected static ?string $slug = 'community-messages';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $open = CommunityMessage::whereNull('hidden_at')->has('reports')->count();

        return $open ? (string) $open : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['user', 'course'])->withCount('reports'))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('When')->since()->sortable(),
                TextColumn::make('course.title')->label('Class')->limit(28),
                TextColumn::make('user.name')->label('Writer')->placeholder('Zirak assistant')->description(fn ($record) => $record->user?->email),
                TextColumn::make('body')->wrap()->limit(220)->placeholder(fn ($record) => $record->attachment_kind ? '['.$record->attachment_kind.']' : '—')->searchable(),
                TextColumn::make('reports_count')->label('Reports')->badge()->color(fn ($state) => $state ? 'danger' : 'gray')->sortable(),
                TextColumn::make('hidden_reason')->label('Hidden')->placeholder('Visible')->wrap(),
            ])
            ->filters([
                Filter::make('reported')->label('Reported, still visible')->query(fn ($query) => $query->whereNull('hidden_at')->has('reports')),
                Filter::make('hidden')->label('Hidden')->query(fn ($query) => $query->whereNotNull('hidden_at')),
            ])
            ->recordActions([
                Action::make('file')->label('Open file')->icon('heroicon-m-paper-clip')->color('gray')
                    ->visible(fn ($record) => (bool) $record->attachment_path)->url(fn ($record) => route('community.file', $record))->openUrlInNewTab(),
                Action::make('hide')->label('Hide')->icon('heroicon-m-eye-slash')->color('danger')
                    ->visible(fn ($record) => $record->hidden_at === null)
                    ->schema([TextInput::make('reason')->default('Against the community rules')->required()->maxLength(190)])
                    ->action(fn ($record, array $data) => $record->hide($data['reason'])),
                Action::make('restore')->label('Show again')->icon('heroicon-m-eye')->color('gray')
                    ->visible(fn ($record) => $record->hidden_at !== null)
                    ->action(function ($record) {
                        $record->reports()->delete();
                        $record->update(['hidden_at' => null, 'hidden_reason' => null]);
                    }),
                Action::make('ban')->label('Ban writer')->icon('heroicon-m-no-symbol')->color('danger')
                    ->visible(fn ($record) => $record->user && ! $record->user->isAdmin() && ! $record->user->isBanned())
                    ->schema([TextInput::make('reason')->label('Reason (the person sees this)')->required()->maxLength(190)])
                    ->requiresConfirmation()
                    ->action(function ($record, array $data) {
                        $record->user->forceFill(['banned_at' => now(), 'ban_reason' => $data['reason']])->save();
                        CommunityMessage::where('user_id', $record->user_id)->whereNull('hidden_at')->update(['hidden_at' => now(), 'hidden_reason' => 'Writer was banned']);
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListCommunityMessages::route('/')];
    }
}
