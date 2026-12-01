<?php

namespace App\Filament\Resources\Testimonials;

use App\Filament\Resources\Testimonials\Pages\ListTestimonials;
use App\Models\Testimonial;
use App\Services\Telegram\TelegramNotifier;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/** Student stories wait here. Nothing is public until it is approved; a rejected story shows its reason to the student. */
class TestimonialResource extends Resource
{
    protected static ?string $model = Testimonial::class;

    protected static string|UnitEnum|null $navigationGroup = 'People';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Student stories';

    protected static ?string $modelLabel = 'student story';

    protected static ?string $slug = 'student-stories';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedVideoCamera;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $waiting = Testimonial::where('status', 'pending')->count();

        return $waiting ? (string) $waiting : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['user', 'course']))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Sent')->since()->sortable(),
                TextColumn::make('user.name')->label('Student')->description(fn ($record) => $record->course?->title),
                TextColumn::make('body')->label('Story')->wrap()->limit(400),
                TextColumn::make('video_id')->label('Video')->formatStateUsing(fn () => 'Watch')->placeholder('No video')
                    ->url(fn ($record) => $record->videoEmbedUrl())->openUrlInNewTab()->color('primary'),
                TextColumn::make('status')->badge()->color(fn ($state) => ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger'][$state] ?? 'gray')
                    ->description(fn ($record) => $record->reject_reason),
            ])
            ->filters([SelectFilter::make('status')->options(['pending' => 'Waiting', 'approved' => 'Published', 'rejected' => 'Rejected'])])
            ->recordActions([
                Action::make('approve')->label('Approve')->icon('heroicon-m-check')->color('success')
                    ->visible(fn ($record) => $record->status !== 'approved')
                    ->action(function ($record) {
                        $record->update(['status' => 'approved', 'reject_reason' => null, 'reviewed_at' => now()]);
                        app(TelegramNotifier::class)->story($record);
                    }),
                Action::make('reject')->label('Reject')->icon('heroicon-m-x-mark')->color('danger')
                    ->visible(fn ($record) => $record->status !== 'rejected')
                    ->schema([Textarea::make('reason')->label('Reason (the student sees this)')->required()->maxLength(190)->rows(3)])
                    ->action(function ($record, array $data) {
                        $record->update(['status' => 'rejected', 'reject_reason' => $data['reason'], 'reviewed_at' => now()]);
                        app(TelegramNotifier::class)->story($record);
                    }),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListTestimonials::route('/')];
    }
}
