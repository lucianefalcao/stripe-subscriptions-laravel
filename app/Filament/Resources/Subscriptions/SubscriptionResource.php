<?php

namespace App\Filament\Resources\Subscriptions;

use App\Billing\PlanCatalog;
use App\Filament\Resources\Subscriptions\Pages\ListSubscriptions;
use App\Models\Subscription;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Subscribers as Stripe last reported them through webhooks.
 * Changes are made in Stripe (or by the customer), never here.
 */
class SubscriptionResource extends Resource
{
    protected static ?string $model = Subscription::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static ?string $navigationLabel = 'Subscribers';

    protected static ?int $navigationSort = 1;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('owner.name')->label('Name')->searchable(),
                TextColumn::make('owner.email')->label('Email')->searchable(),
                TextColumn::make('stripe_price')
                    ->label('Plan')
                    ->formatStateUsing(fn (?string $state): string => app(PlanCatalog::class)->findPrice($state)?->label() ?? (string) $state),
                TextColumn::make('stripe_status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active', 'trialing' => 'success',
                        'past_due', 'incomplete', 'unpaid' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('pause_resumes_at')->label('Paused until')->date()->placeholder('—'),
                TextColumn::make('ends_at')->label('Ends')->date()->placeholder('—')->sortable(),
                TextColumn::make('created_at')->label('Since')->date()->sortable(),
            ])
            ->filters([
                SelectFilter::make('stripe_status')->label('Status')->options([
                    'active' => 'Active',
                    'trialing' => 'Trialing',
                    'past_due' => 'Past due',
                    'canceled' => 'Canceled',
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSubscriptions::route('/'),
        ];
    }
}
