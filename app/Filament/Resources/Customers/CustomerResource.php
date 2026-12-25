<?php

namespace App\Filament\Resources\Customers;

use App\Models\Customer;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Livewire\Component;
use UnitEnum;

class CustomerResource extends Resource
{
    protected static ?string $model = Customer::class;

    protected static ?string $slug = 'clients';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Ventes';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'client';

    protected static ?string $pluralModelLabel = 'clients';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nom')->searchable(),
                TextColumn::make('phone')->label('Téléphone')->placeholder('Non renseigné')->searchable(),
                TextColumn::make('email')->label('E-mail')->placeholder('Non renseigné')->searchable(),
                TextColumn::make('orders_count')->label('Commandes')->counts('orders'),
                TextColumn::make('custom_requests_count')->label('For You')->counts('customRequests'),
                TextColumn::make('created_at')->label('Inscrit le')->date('d/m/Y')->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([
                Action::make('reset')
                    ->label('Mot de passe oublié')
                    ->visible(fn (Customer $record) => $record->phone !== null)
                    ->requiresConfirmation()
                    ->modalDescription('Ouvre WhatsApp avec un lien pour choisir un nouveau mot de passe, valable 24 heures. Il part au numéro du compte : ne l’envoyez jamais à un autre numéro.')
                    ->action(fn (Customer $record, Component $livewire) => $livewire->redirect("https://wa.me/216{$record->phone}?text=".rawurlencode(__('account.whatsapp', ['url' => $record->resetUrl(false, 60 * 24)], $record->locale)))),
                DeleteAction::make()->modalDescription('Le compte est supprimé. Ses commandes restent dans l’admin.'),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageCustomers::route('/')];
    }
}
