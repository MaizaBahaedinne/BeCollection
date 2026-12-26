<?php

namespace App\Filament\Resources\CustomRequests\Pages;

use App\Enums\CustomStatus;
use App\Filament\Resources\CustomRequests\CustomRequestResource;
use App\Filament\Support\PriceInput;
use App\Models\CustomRequest;
use App\Services\ShopMailer;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;

class ViewCustomRequest extends ViewRecord
{
    protected static string $resource = CustomRequestResource::class;

    public function getTitle(): string
    {
        return "Demande {$this->getRecord()->number}";
    }

    protected function getHeaderActions(): array
    {
        $steps = collect(CustomStatus::cases())->map(fn (CustomStatus $status) => Action::make($status->value)
            ->label($status->actionLabel())
            ->color($status === CustomStatus::Cancelled ? 'gray' : 'primary')
            ->requiresConfirmation()
            ->visible(fn (CustomRequest $record) => in_array($status, $record->status->next(), true))
            ->authorize('update')
            ->action(fn (CustomRequest $record) => $this->attempt(fn () => $record->advance($status), $status->getLabel())));

        return [
            Action::make('quote')
                ->label(fn (CustomRequest $record) => $record->status === CustomStatus::New ? 'Fixer le prix' : 'Changer le prix')
                ->visible(fn (CustomRequest $record) => in_array($record->status, [CustomStatus::New, CustomStatus::Quoted], true))
                ->authorize('update')
                ->modalDescription(fn (CustomRequest $record) => $record->email && ShopMailer::ready()
                    ? "Le client voit ce prix sur sa page de suivi et reçoit un e-mail à {$record->email}."
                    : 'Le client voit ce prix sur sa page de suivi. Aucun e-mail ne part : prévenez-le avec le bouton WhatsApp ou par téléphone.')
                ->fillForm(fn (CustomRequest $record) => $record->only(['price', 'deposit', 'reply']))
                ->schema([
                    PriceInput::make('price')->label('Prix total, livraison comprise')->minValue(0.001)->required(),
                    PriceInput::make('deposit')->label('Acompte à payer avant la fabrication')->helperText('0 : pas d’acompte.')->lte('price')->required(),
                    Textarea::make('reply')->label('Message au client')->helperText('Par exemple : délai, technique d’impression, façon de payer l’acompte.')->maxLength(1000),
                ])
                ->action(fn (CustomRequest $record, array $data) => $this->attempt(fn () => $record->quote($data['price'], $data['deposit'], $data['reply'] ?? null), 'Prix enregistré')),
            Action::make('whatsapp')
                ->label('Prévenir sur WhatsApp')
                ->color('gray')
                ->visible(fn (CustomRequest $record) => $record->status === CustomStatus::Quoted)
                ->url(fn (CustomRequest $record) => "https://wa.me/216{$record->phone}?text=".rawurlencode(__('site.foryou.message', ['number' => $record->number, 'url' => $record->url()], $record->locale)), true),
            Action::make('deposit')
                ->label('Acompte reçu')
                ->requiresConfirmation()
                ->visible(fn (CustomRequest $record) => $record->status === CustomStatus::Accepted && $record->deposit > 0 && ! $record->deposit_paid_at)
                ->authorize('update')
                ->action(fn (CustomRequest $record) => $this->attempt(fn () => $record->markDepositPaid(), 'Acompte noté')),
            ...$steps,
        ];
    }

    private function attempt(callable $callback, string $done): void
    {
        try {
            $callback();
            Notification::make()->success()->title($done)->send();
        } catch (ValidationException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }

    public function infolist(Schema $schema): Schema
    {
        $money = fn (int $state) => Money::format($state);
        $sides = ['front' => 'Devant', 'back' => 'Dos'];
        $fonts = ['bloc' => 'Alexandria', 'affiche' => 'Lalezar', 'plume' => 'Aref Ruqaa'];

        return $schema->components([
            Section::make('Client')->columns(2)->schema([
                TextEntry::make('customer_name')->label('Nom'),
                TextEntry::make('phone')->label('Téléphone')->url(fn (CustomRequest $record) => "tel:+216{$record->phone}"),
                TextEntry::make('email')->label('E-mail')->placeholder('Non renseigné'),
                TextEntry::make('city')->label('Ville')->placeholder('Non renseignée'),
                TextEntry::make('note')->label('Note du client')->placeholder('Aucune')->columnSpanFull(),
            ]),
            Section::make('Devis')->columns(2)->schema([
                TextEntry::make('status')->label('État')->badge(),
                TextEntry::make('price')->label('Prix total')->placeholder('À fixer')->formatStateUsing($money),
                TextEntry::make('deposit')->label('Acompte demandé')->formatStateUsing($money),
                TextEntry::make('deposit_paid_at')->label('Acompte reçu le')->placeholder('Non reçu')->dateTime('d/m/Y H:i'),
                TextEntry::make('reply')->label('Message au client')->placeholder('Aucun')->columnSpanFull(),
            ]),
            Section::make('À fabriquer')->columns(3)->columnSpanFull()->schema([
                TextEntry::make('product_name')->label('Article'),
                TextEntry::make('variant')->label('Déclinaison')->placeholder('Taille unique')->state(fn (CustomRequest $record) => collect([$record->color, $record->size])->filter()->join(', ')),
                TextEntry::make('quantity')->label('Quantité'),
                TextEntry::make('elements')->label('Dessin')->columnSpanFull()->listWithLineBreaks()->copyable()->state(fn (CustomRequest $record) => array_map(fn (array $l) => $sides[$l['side']].' : '.match ($l['type']) {
                    'text' => "texte « {$l['text']} », police {$fonts[$l['font']]}, couleur {$l['color']}",
                    'shape' => "forme {$l['shape']}, couleur {$l['color']}",
                    'motif' => "motif {$l['name']}",
                    'image' => 'image '.($l['file'] + 1),
                }, $record->design)),
                TextEntry::make('files')->label('Fichiers du client')->placeholder('Aucun')->html()->state(fn (CustomRequest $record) => collect($record->images)->keys()
                    ->map(fn (int $i) => '<a href="'.e($record->imageUrl($i)).'" target="_blank" rel="noopener" style="text-decoration:underline">Image '.($i + 1).'</a>')->join(', ') ?: null),
                TextEntry::make('page')->label('Aperçu')->state('Voir le dessin sur la maquette')->url(fn (CustomRequest $record) => $record->url(), true),
            ]),
        ]);
    }
}
