<?php

namespace App\Filament\Resources\StripeEvents;

use App\Enums\StripeEventStatus;
use App\Filament\Resources\StripeEvents\Pages\ListStripeEvents;
use App\Filament\Resources\StripeEvents\Pages\ViewStripeEvent;
use App\Models\StripeEvent;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\CodeEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * A read-only log of every webhook Stripe sent, with a retry action for
 * events that failed.
 */
class StripeEventResource extends Resource
{
    protected static ?string $model = StripeEvent::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBolt;

    protected static ?string $navigationLabel = 'Webhook events';

    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Event')
                ->columns(2)
                ->schema([
                    TextEntry::make('stripe_event_id')->label('Event id')->copyable(),
                    TextEntry::make('type'),
                    TextEntry::make('status')->badge(),
                    TextEntry::make('attempts'),
                    TextEntry::make('stripe_created_at')->label('Created at Stripe')->dateTime(),
                    TextEntry::make('processed_at')->dateTime()->placeholder('Not yet'),
                    TextEntry::make('error')->columnSpanFull()->placeholder('None'),
                ]),
            Section::make('Payload')
                ->collapsed()
                ->schema([
                    CodeEntry::make('payload')->hiddenLabel(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('stripe_created_at', 'desc')
            ->columns([
                TextColumn::make('type')->searchable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('attempts')->numeric(),
                TextColumn::make('stripe_created_at')->label('Created at Stripe')->dateTime()->sortable(),
                TextColumn::make('processed_at')->since()->placeholder('—'),
                TextColumn::make('stripe_event_id')->label('Event id')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->options(StripeEventStatus::class),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('retry')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->visible(fn (StripeEvent $record): bool => $record->status === StripeEventStatus::Failed)
                    ->requiresConfirmation()
                    ->action(function (StripeEvent $record): void {
                        $record->retry();

                        Notification::make()->title('Event queued again')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStripeEvents::route('/'),
            'view' => ViewStripeEvent::route('/{record}'),
        ];
    }
}
