<?php

namespace App\Filament\Resources\CustomRequests;

use App\Enums\CustomStatus;
use App\Models\CustomRequest;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class CustomRequestResource extends Resource
{
    protected static ?string $model = CustomRequest::class;

    protected static ?string $slug = 'for-you';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaintBrush;

    protected static string|UnitEnum|null $navigationGroup = 'For You';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Demandes';

    protected static ?string $modelLabel = 'demande For You';

    protected static ?string $pluralModelLabel = 'demandes For You';

    public static function getNavigationBadge(): ?string
    {
        return ((string) CustomRequest::where('status', CustomStatus::New)->count()) ?: null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('number')->label('Numéro')->searchable(),
                TextColumn::make('created_at')->label('Date')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('status')->label('État')->badge(),
                TextColumn::make('customer_name')->label('Client')->searchable(),
                TextColumn::make('phone')->label('Téléphone')->searchable(),
                TextColumn::make('product_name')->label('Article'),
                TextColumn::make('quantity')->label('Quantité'),
                TextColumn::make('price')->label('Prix')->placeholder('À fixer')->formatStateUsing(fn (int $state) => Money::format($state)),
            ])
            ->filters([SelectFilter::make('status')->label('État')->options(CustomStatus::class)->multiple()])
            ->defaultSort('id', 'desc')
            ->recordActions([ViewAction::make()]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCustomRequests::route('/'),
            'view' => Pages\ViewCustomRequest::route('/{record}'),
        ];
    }
}
