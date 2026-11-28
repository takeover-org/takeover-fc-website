<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Roles\Schemas\RoleForm;
use App\Support\Access;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRole extends EditRecord
{
    protected static string $resource = RoleResource::class;

    /** @var array<int, string> */
    private array $permissions = [];

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return [...$data, ...RoleForm::fillPermissions($this->getRecord())];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        [$data, $this->permissions] = RoleForm::extractPermissions($data);

        if ($this->getRecord()->is_locked) {
            unset($data['name']);
            $this->permissions = Access::all();
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $this->getRecord()->syncPermissions($this->permissions);
    }
}
