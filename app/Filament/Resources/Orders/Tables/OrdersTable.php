<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\Fulfilment;
use App\Enums\OrderStatus;
use App\Support\Money;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('number')->label('Numéro')->searchable(),
                TextColumn::make('created_at')->label('Date')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('status')->label('État')->badge(),
                TextColumn::make('customer_name')->label('Client')->searchable(),
                TextColumn::make('phone')->label('Téléphone')->searchable(),
                TextColumn::make('fulfilment')->label('Mode'),
                TextColumn::make('total')->label('Total')->formatStateUsing(fn (int $state) => Money::format($state)),
            ])
            ->filters([
                SelectFilter::make('status')->label('État')->options(OrderStatus::class)->multiple(),
                SelectFilter::make('fulfilment')->label('Mode')->options(Fulfilment::class),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([ViewAction::make()]);
    }
}
