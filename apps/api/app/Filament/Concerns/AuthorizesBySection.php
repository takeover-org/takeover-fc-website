<?php

namespace App\Filament\Concerns;

use App\Support\Access;
use Illuminate\Database\Eloquent\Model;

/**
 * Every resource's access comes from one section in App\Support\Access.
 * A resource sets `protected static string $section` and uses this trait; the
 * menu, the list, the buttons and the routes then all follow the same
 * permission, checked on the server.
 */
trait AuthorizesBySection
{
    protected static function allows(string $action): bool
    {
        return auth()->user()?->can(Access::permission(static::$section, $action)) ?? false;
    }

    public static function canViewAny(): bool
    {
        return static::allows('view');
    }

    public static function canView(Model $record): bool
    {
        return static::allows('view');
    }

    public static function canCreate(): bool
    {
        return static::allows('create');
    }

    public static function canEdit(Model $record): bool
    {
        return static::allows('edit');
    }

    public static function canDelete(Model $record): bool
    {
        return static::allows('delete');
    }

    public static function canDeleteAny(): bool
    {
        return static::allows('delete');
    }
}
