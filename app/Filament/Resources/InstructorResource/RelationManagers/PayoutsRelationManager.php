<?php

namespace App\Filament\Resources\InstructorResource\RelationManagers;

use App\Enums\PayoutStatus;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class PayoutsRelationManager extends RelationManager
{
    protected static string $relationship = 'payouts';

    protected static ?string $title = 'Payout history';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->dateTime()->label('Date'),
                Tables\Columns\TextColumn::make('amount_cents')
                    ->label('Amount')
                    ->formatStateUsing(fn (int $state): string => number_format($state / 100, 2).' '.config('revenue.currency', 'EGP')),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (PayoutStatus $state): string => match ($state) {
                        PayoutStatus::Succeeded => 'success',
                        PayoutStatus::Failed => 'danger',
                        PayoutStatus::Processing => 'warning',
                        PayoutStatus::Pending => 'gray',
                    }),
                Tables\Columns\TextColumn::make('provider_ref')
                    ->label('Provider ref')
                    ->state(fn ($record): string => $record->providerTransactions()
                        ->whereNotNull('external_ref')
                        ->latest('id')
                        ->value('external_ref') ?? '—'),
            ])
            ->headerActions([])
            ->actions([])
            ->bulkActions([]);
    }
}
