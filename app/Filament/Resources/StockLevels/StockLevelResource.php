<?php

namespace App\Filament\Resources\StockLevels;

use App\Enums\Role;
use App\Filament\Resources\StockLevels\Pages\ListStockLevels;
use App\Filament\Resources\StockLevels\Tables\StockLevelsTable;
use App\Models\StockLevel;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class StockLevelResource extends Resource
{
    protected static ?string $model = StockLevel::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static string|UnitEnum|null $navigationGroup = 'Magasins';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'stock';

    protected static ?string $pluralModelLabel = 'stocks';

    public static function table(Table $table): Table
    {
        return StockLevelsTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();

        return parent::getEloquentQuery()
            ->with(['store', 'variant.product', 'variant.color'])
            ->when($user->role !== Role::Admin, fn (Builder $q) => $q->where('store_id', $user->store_id));
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStockLevels::route('/'),
        ];
    }
}
