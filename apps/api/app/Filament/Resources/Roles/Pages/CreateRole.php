<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Roles\Schemas\RoleForm;
use Filament\Resources\Pages\CreateRecord;

class CreateRole extends CreateRecord
{
    protected static string $resource = RoleResource::class;

    /** @var array<int, string> */
    private array $permissions = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        [$data, $this->permissions] = RoleForm::extractPermissions($data);

        return [...$data, 'guard_name' => 'web'];
    }

    protected function afterCreate(): void
    {
        $this->getRecord()->syncPermissions($this->permissions);
    }
}
