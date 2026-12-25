<?php

namespace App\Filament\Widgets;

use App\Enums\CustomStatus;
use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Filament\Resources\CustomRequests\CustomRequestResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\StockLevels\StockLevelResource;
use App\Models\CustomRequest;
use App\Models\Order;
use App\Models\StockLevel;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ToDo extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $heading = 'À faire';

    protected function getStats(): array
    {
        $user = auth()->user();
        $orders = fn (OrderStatus $status) => Order::query()->visibleTo($user)->where('status', $status)->count();
        $link = fn (OrderStatus $status) => OrderResource::getUrl('index', ['filters' => ['status' => ['values' => [$status->value]]]]);
        $admin = $user->role === Role::Admin;

        return array_filter([
            Stat::make('Commandes à confirmer', $orders(OrderStatus::New))->description('Appeler le client')->url($link(OrderStatus::New)),
            Stat::make('Commandes à préparer', $orders(OrderStatus::Confirmed))->description('Déjà confirmées')->url($link(OrderStatus::Confirmed)),
            $admin ? Stat::make('Prix For You à fixer', CustomRequest::where('status', CustomStatus::New)->count())->description('Nouvelles demandes')
                ->url(CustomRequestResource::getUrl('index', ['filters' => ['status' => ['values' => [CustomStatus::New->value]]]])) : null,
            Stat::make('Tailles épuisées', StockLevel::where('quantity', 0)->when(! $admin, fn ($q) => $q->where('store_id', $user->store_id))->count())
                ->description($admin ? 'Tous magasins' : 'Dans votre magasin')->url(StockLevelResource::getUrl()),
        ]);
    }
}
