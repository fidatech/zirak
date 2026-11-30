<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\CommunityMessage;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->searchable()->placeholder('—'),
                TextColumn::make('nickname')->placeholder('—'),
                TextColumn::make('phone')->searchable()->placeholder('—'),
                TextColumn::make('email')->searchable()->placeholder('—')
                    ->icon(fn ($record) => $record->email ? ($record->email_verified_at ? 'heroicon-m-check-badge' : 'heroicon-m-clock') : null)
                    ->iconColor(fn ($record) => $record->email_verified_at ? 'success' : 'warning')
                    ->tooltip(fn ($record) => $record->email ? ($record->email_verified_at ? 'Email confirmed' : 'Waiting for the confirmation code') : null),
                TextColumn::make('telegram_username')->label('Telegram')->formatStateUsing(fn ($state) => '@'.$state)
                    ->placeholder(fn ($record) => $record->telegram_id ? 'linked' : '—')->toggleable(),
                TextColumn::make('role')->badge(),
                TextColumn::make('enrollments_count')->counts('enrollments')->label('Courses'),
                TextColumn::make('created_at')->dateTime()->sortable(),
                TextColumn::make('banned_at')->label('Safety')->placeholder('—')->badge()->color('danger')
                    ->getStateUsing(fn ($record) => $record->isBanned() ? 'Banned' : ($record->isMuted() ? 'Muted' : ($record->strikes ? $record->strikes.' warnings' : null))),
            ])
            ->filters([SelectFilter::make('role')->options(['student' => 'Student', 'instructor' => 'Instructor', 'admin' => 'Admin'])])
            ->recordActions([
                // For someone whose code email never arrived: the admin vouches for the address.
                Action::make('confirmEmail')->label('Confirm email')->icon('heroicon-m-check-badge')->color('gray')
                    ->visible(fn ($record) => filled($record->email) && $record->email_verified_at === null)
                    ->requiresConfirmation()
                    ->action(fn ($record) => $record->forceFill(['email_verified_at' => now()])->save()),
                EditAction::make(),
                // Keeping the communities safe: a day of silence, or closing the account.
                ActionGroup::make([
                    Action::make('mute')->label('Mute for 24 hours')->icon('heroicon-m-speaker-x-mark')
                        ->visible(fn ($record) => ! $record->isAdmin() && ! $record->isMuted())
                        ->action(fn ($record) => $record->forceFill(['muted_until' => now()->addDay()])->save()),
                    Action::make('unmute')->label('Unmute')->icon('heroicon-m-speaker-wave')
                        ->visible(fn ($record) => $record->isMuted())
                        ->action(fn ($record) => $record->forceFill(['muted_until' => null, 'strikes' => 0])->save()),
                    Action::make('ban')->label('Ban account')->icon('heroicon-m-no-symbol')->color('danger')
                        ->visible(fn ($record) => ! $record->isAdmin() && ! $record->isBanned())
                        ->schema([TextInput::make('reason')->label('Reason (the person sees this)')->required()->maxLength(190)])
                        ->requiresConfirmation()
                        ->action(function ($record, array $data) {
                            $record->forceFill(['banned_at' => now(), 'ban_reason' => $data['reason']])->save();
                            CommunityMessage::where('user_id', $record->id)->whereNull('hidden_at')->update(['hidden_at' => now(), 'hidden_reason' => 'Writer was banned']);
                        }),
                    Action::make('unban')->label('Lift the ban')->icon('heroicon-m-arrow-uturn-left')
                        ->visible(fn ($record) => $record->isBanned())
                        ->requiresConfirmation()
                        ->action(fn ($record) => $record->forceFill(['banned_at' => null, 'ban_reason' => null, 'strikes' => 0])->save()),
                ])->tooltip('Safety'),
            ]);
    }
}
