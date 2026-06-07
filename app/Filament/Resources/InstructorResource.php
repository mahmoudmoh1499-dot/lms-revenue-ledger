<?php

namespace App\Filament\Resources;

use App\Filament\Resources\InstructorResource\Pages;
use App\Filament\Resources\InstructorResource\RelationManagers\PayoutsRelationManager;
use App\Models\Instructor;
use App\Services\InstructorBalanceService;
use Filament\Forms\Form;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class InstructorResource extends Resource
{
    protected static ?string $model = Instructor::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationLabel = 'Instructors';

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Section::make('Instructor')
                    ->schema([
                        TextEntry::make('name'),
                        TextEntry::make('external_payout_account_id')->label('Payout account'),
                    ]),
                Section::make('Balance summary')
                    ->schema([
                        TextEntry::make('owed_cents')
                            ->label('Total owed')
                            ->state(fn (Instructor $record): string => self::formatMoney(self::balance($record)['owed_cents'])),
                        TextEntry::make('paid_cents')
                            ->label('Total paid')
                            ->state(fn (Instructor $record): string => self::formatMoney(self::balance($record)['paid_cents'])),
                        TextEntry::make('outstanding_cents')
                            ->label('Outstanding')
                            ->state(fn (Instructor $record): string => self::formatMoney(self::balance($record)['outstanding_cents'])),
                        TextEntry::make('pending_cents')
                            ->label('Pending payout')
                            ->state(fn (Instructor $record): string => self::formatMoney(self::balance($record)['pending_cents'])),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->searchable(),
                Tables\Columns\TextColumn::make('external_payout_account_id')->label('Account'),
                Tables\Columns\TextColumn::make('outstanding_cents')
                    ->label('Outstanding')
                    ->state(fn (Instructor $record): string => self::formatMoney(self::balance($record)['outstanding_cents'])),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [
            PayoutsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInstructors::route('/'),
            'view' => Pages\ViewInstructor::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    /**
     * @return array{owed_cents: int, paid_cents: int, outstanding_cents: int, pending_cents: int}
     */
    private static function balance(Instructor $record): array
    {
        return app(InstructorBalanceService::class)->summary($record);
    }

    private static function formatMoney(int $cents): string
    {
        return number_format($cents / 100, 2).' '.config('revenue.currency', 'EGP');
    }
}
