<?php

namespace App\Services;

use App\Enums\Role;
use App\Filament\Resources\CustomRequests\CustomRequestResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\CustomRequest;
use App\Models\Order;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

/** Prévient l'équipe : cloche de l'admin et e-mail. */
class TeamNotifier
{
    public function __construct(private ShopMailer $mailer) {}

    public function order(Order $order): void
    {
        // Les magasins qui préparent ou remettent la commande, et les administrateurs.
        $stores = $order->items()->pluck('store_id')->push($order->pickup_store_id)->filter()->unique();
        $users = User::where('role', Role::Admin)->orWhere(fn ($q) => $q->whereNotNull('role')->whereIn('store_id', $stores))->get();
        $total = number_format($order->total / 1000, 3, ',', ' ').' DT';

        $url = OrderResource::getUrl('view', ['record' => $order], panel: 'admin');

        $this->send($users, "Nouvelle commande {$order->number}", "{$order->customer_name}, $total", Heroicon::OutlinedClipboardDocumentList, $url);
        $this->mailer->teamOrder($users, $order, $url);
    }

    public function custom(CustomRequest $custom, string $title): void
    {
        $users = User::where('role', Role::Admin)->get();
        $url = CustomRequestResource::getUrl('view', ['record' => $custom], panel: 'admin');

        $this->send($users, "$title {$custom->number}", "{$custom->customer_name}, {$custom->product_name}", Heroicon::OutlinedPaintBrush, $url);
        $this->mailer->teamCustom($users, $custom, "$title {$custom->number}", $url);
    }

    /** @param Collection<int, User> $users */
    private function send(Collection $users, string $title, string $body, Heroicon $icon, string $url): void
    {
        // Jamais bloquant pour le client. notifyNow : pas besoin d'un programme de file d'attente sur le serveur.
        rescue(function () use ($users, $title, $body, $icon, $url) {
            $message = Notification::make()->title($title)->body(e($body))->icon($icon)
                ->actions([Action::make('open')->label('Ouvrir')->url($url)->markAsRead()])->toDatabase();
            $users->each(fn (User $user) => $user->notifyNow($message));
        });
    }
}
