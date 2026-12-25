<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Support\Money;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestOrders extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Dernières commandes')
            ->query(Order::query()->visibleTo(auth()->user())->latest('id')->limit(8))
            ->paginated(false)
            ->emptyStateHeading('Aucune commande')
            ->recordUrl(fn (Order $record) => OrderResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('number')->label('Numéro'),
                TextColumn::make('created_at')->label('Date')->dateTime('d/m/Y H:i'),
                TextColumn::make('customer_name')->label('Client'),
                TextColumn::make('status')->label('État')->badge(),
                TextColumn::make('total')->label('Total')->formatStateUsing(fn (int $state) => Money::format($state)),
            ]);
    }
}
