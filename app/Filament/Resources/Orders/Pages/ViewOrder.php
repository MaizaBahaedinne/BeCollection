<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Enums\Fulfilment;
use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    public function getTitle(): string
    {
        return "Commande {$this->getRecord()->number}";
    }

    protected function getHeaderActions(): array
    {
        return collect(OrderStatus::cases())->map(fn (OrderStatus $status) => Action::make($status->value)
            ->label($status->actionLabel())
            ->color($status->restocks() ? 'gray' : 'primary')
            ->requiresConfirmation()
            ->modalDescription($status->restocks() ? 'Les pièces seront remises en stock.' : null)
            ->visible(fn (Order $record) => in_array($status, $record->status->next($record->fulfilment), true))
            ->authorize('update')
            ->action(function (Order $record) use ($status) {
                try {
                    app(OrderService::class)->advance($record, $status);
                    Notification::make()->success()->title("Commande : {$status->getLabel()}")->send();
                } catch (ValidationException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                }
            }))->all();
    }

    public function infolist(Schema $schema): Schema
    {
        $delivery = fn (Order $record) => $record->fulfilment === Fulfilment::Delivery;

        return $schema->components([
            Section::make('Client')->columns(2)->schema([
                TextEntry::make('customer_name')->label('Nom'),
                TextEntry::make('phone')->label('Téléphone')->url(fn (Order $record) => 'tel:'.preg_replace('/[^0-9+]/', '', $record->phone)),
                TextEntry::make('email')->label('E-mail')->placeholder('Non renseigné'),
                TextEntry::make('address')->label('Adresse')->visible($delivery)
                    ->state(fn (Order $record) => collect([$record->address, $record->city, $record->governorate])->filter()->join(', ')),
                TextEntry::make('pickupStore.name')->label('Retrait à')->hidden($delivery),
                TextEntry::make('note')->label('Note du client')->placeholder('Aucune')->columnSpanFull(),
            ]),
            Section::make('Commande')->columns(2)->schema([
                TextEntry::make('status')->label('État')->badge(),
                TextEntry::make('fulfilment')->label('Mode'),
                TextEntry::make('subtotal')->label('Articles')->formatStateUsing(fn (int $state) => Money::format($state)),
                TextEntry::make('promo_code')->label('Code promo')->visible(fn (Order $record) => $record->promo_code !== null)
                    ->formatStateUsing(fn (string $state, Order $record) => $record->discount ? "$state, remise de ".Money::format($record->discount) : "$state, livraison gratuite"),
                TextEntry::make('shipping_fee')->label('Livraison')->formatStateUsing(fn (int $state) => Money::format($state)),
                TextEntry::make('total')->label('À encaisser')->weight('bold')->formatStateUsing(fn (int $state) => Money::format($state)),
            ]),
            RepeatableEntry::make('items')->label('Articles à préparer')->columnSpanFull()->columns(4)->schema([
                TextEntry::make('product_name')->label('Article'),
                TextEntry::make('details')->label('Déclinaison')->state(fn ($record) => collect([$record->color, $record->size, $record->sku])->filter()->join(', ')),
                TextEntry::make('quantity')->label('Quantité'),
                TextEntry::make('store.name')->label('Prendre dans'),
            ]),
            RepeatableEntry::make('events')->label('Historique')->columnSpanFull()->columns(3)->schema([
                TextEntry::make('status')->label('État')->badge(),
                TextEntry::make('created_at')->label('Date')->dateTime('d/m/Y H:i'),
                TextEntry::make('user.name')->label('Par')->placeholder('Client'),
            ]),
        ]);
    }
}
