<?php

namespace App\Filament\Resources\CancellationAttempts;

use App\Billing\PlanCatalog;
use App\Enums\CancellationOutcome;
use App\Enums\CancellationReason;
use App\Filament\Resources\CancellationAttempts\Pages\ListCancellationAttempts;
use App\Models\CancellationAttempt;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Every visit to the cancel flow: why customers wanted to leave, what they
 * were offered and what they chose. Attempts with no outcome were abandoned.
 */
class CancellationAttemptResource extends Resource
{
    protected static ?string $model = CancellationAttempt::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHandRaised;

    protected static ?string $navigationLabel = 'Cancellations';

    protected static ?int $navigationSort = 2;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('user.email')->label('Customer')->searchable(),
                TextColumn::make('stripe_price')
                    ->label('Plan')
                    ->formatStateUsing(fn (?string $state): string => app(PlanCatalog::class)->findPrice($state)?->label() ?? (string) $state),
                TextColumn::make('reason')->badge()->color('gray'),
                TextColumn::make('offers_shown')
                    ->label('Offers shown')
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->badge()
                    ->color('info'),
                TextColumn::make('outcome')->badge()->placeholder('Abandoned'),
                TextColumn::make('feedback')->limit(40)->tooltip(fn (CancellationAttempt $record): ?string => $record->feedback)->toggleable(),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('reason')->options(CancellationReason::class),
                SelectFilter::make('outcome')->options(CancellationOutcome::class),
                TernaryFilter::make('retained')
                    ->queries(
                        true: fn (Builder $query) => $query->whereIn('outcome', [
                            CancellationOutcome::Paused, CancellationOutcome::Downgraded, CancellationOutcome::Discounted,
                        ]),
                        false: fn (Builder $query) => $query->where('outcome', CancellationOutcome::Cancelled),
                    ),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCancellationAttempts::route('/'),
        ];
    }
}
