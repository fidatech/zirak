<?php

namespace App\Filament\Resources\Users\Tables;

use Filament\Actions\Action;
use Filament\Actions\EditAction;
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
            ])
            ->filters([SelectFilter::make('role')->options(['student' => 'Student', 'instructor' => 'Instructor', 'admin' => 'Admin'])])
            ->recordActions([
                // For someone whose code email never arrived: the admin vouches for the address.
                Action::make('confirmEmail')->label('Confirm email')->icon('heroicon-m-check-badge')->color('gray')
                    ->visible(fn ($record) => filled($record->email) && $record->email_verified_at === null)
                    ->requiresConfirmation()
                    ->action(fn ($record) => $record->forceFill(['email_verified_at' => now()])->save()),
                EditAction::make(),
            ]);
    }
}
