<?php

namespace App\Filament\Resources\Motifs;

use App\Models\Motif;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class MotifResource extends Resource
{
    protected static ?string $model = Motif::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'For You';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Motifs';

    protected static ?string $modelLabel = 'motif For You';

    protected static ?string $pluralModelLabel = 'motifs For You';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name.fr')->label('Nom en français')->required()->maxLength(255),
            TextInput::make('name.ar')->label('Nom en arabe')->maxLength(255)->extraInputAttributes(['dir' => 'rtl']),
            TextInput::make('name.en')->label('Nom en anglais')->maxLength(255),
            FileUpload::make('path')->label('Dessin')->helperText('PNG ou WebP à fond transparent.')->disk('public')->directory('motifs')->image()->acceptedFileTypes(['image/png', 'image/webp'])->maxSize(5120)->required(),
            Toggle::make('is_active')->label('Proposé aux clients')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('path')->label('Dessin')->disk('public'),
                TextColumn::make('name.fr')->label('Nom'),
                IconColumn::make('is_active')->label('Proposé')->boolean(),
            ])
            ->reorderable('position')
            ->defaultSort('position')
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageMotifs::route('/')];
    }
}
