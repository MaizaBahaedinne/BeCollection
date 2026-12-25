<?php

namespace App\Filament\Resources\Users\Pages;

use App\Enums\Role;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()->hidden(fn (User $record) => $record->is(auth()->user()))];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        // Personne ne peut retirer son propre rôle et se retrouver bloqué dehors.
        if ($record->is(auth()->user())) {
            unset($data['role'], $data['store_id']);
        } elseif (in_array($data['role'], [Role::Admin, Role::Admin->value], true)) {
            $data['store_id'] = null;
        }
        $record->forceFill($data)->save();

        return $record;
    }
}
