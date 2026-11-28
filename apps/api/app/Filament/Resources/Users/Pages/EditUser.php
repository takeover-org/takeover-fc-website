<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\Role;
use App\Support\Access;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Exceptions\Halt;

/**
 * No delete button: an account is switched off and keeps its history. And the
 * panel refuses any save that would leave the club with no active
 * administrator, or lock the person editing out of their own account.
 */
class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function beforeSave(): void
    {
        Access::grantableOrFail(auth()->user(), (array) ($this->data['roles'] ?? []));

        $user = $this->getRecord();
        $staysActive = (bool) ($this->data['is_active'] ?? false);
        $adminId = Role::where('name', Access::ADMIN_ROLE)->value('id');
        $staysAdmin = in_array($adminId, array_map('intval', (array) ($this->data['roles'] ?? [])), true);

        if ($user->is(auth()->user()) && ! $staysActive) {
            $this->refuse('You cannot switch off your own account.');
        }

        $isActiveAdmin = $user->is_active && $user->isAdmin();
        if ($isActiveAdmin && (! $staysActive || ! $staysAdmin) && Access::activeAdminCount() <= 1) {
            $this->refuse('This is the only active administrator. Give someone else the Administrator role first.');
        }
    }

    private function refuse(string $message): never
    {
        Notification::make()->title('Nothing was saved')->body($message)->danger()->persistent()->send();

        throw new Halt;
    }
}
