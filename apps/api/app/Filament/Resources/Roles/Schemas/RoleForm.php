<?php

namespace App\Filament\Resources\Roles\Schemas;

use App\Models\Role;
use App\Support\Access;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;

/**
 * A role and its permissions, laid out as one row of tick boxes per section of
 * the panel, grouped the way the menu is.
 */
class RoleForm
{
    public static function configure(Schema $schema): Schema
    {
        $locked = fn (?Role $record) => (bool) $record?->is_locked;

        $groups = collect(Access::SECTIONS)->groupBy(fn (array $s) => $s[1], preserveKeys: true);

        return $schema->components([
            Section::make('Role')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('name')
                        ->required()
                        ->maxLength(60)
                        ->unique(ignoreRecord: true)
                        ->disabled($locked)
                        ->placeholder('e.g. Academy coach'),
                    TextInput::make('description')
                        ->label('What this role is for')
                        ->maxLength(255),
                ]),

            Section::make('Permissions')
                ->visible($locked)
                ->columnSpanFull()
                ->schema([
                    Text::make('Administrators can do everything in the panel, always. This role cannot be restricted, renamed or removed, so nobody can lock the club out.'),
                ]),

            ...$groups->map(fn ($sections, string $group) => Section::make($group)
                ->hidden($locked)
                ->columnSpanFull()
                ->compact()
                ->schema($sections->map(fn (array $s, string $key) => CheckboxList::make("perm_{$key}")
                    ->label($s[0])
                    ->options(Access::options($key))
                    ->disableOptionWhen(fn (string $value) => ! self::actorHolds($value))
                    ->columns(4)
                    ->gridDirection('row')
                    ->bulkToggleable()
                )->values()->all())
            )->values()->all(),
        ]);
    }

    /** People can only hand out permissions they hold themselves. */
    public static function actorHolds(string $permission): bool
    {
        $user = auth()->user();

        return $user && ($user->isAdmin() || $user->hasPermissionTo($permission));
    }

    /**
     * Splits the tick boxes back into one permission list.
     *
     * @param  array<string, mixed>  $data
     * @return array{0: array<string, mixed>, 1: array<int, string>}
     */
    public static function extractPermissions(array $data): array
    {
        $permissions = [];
        foreach (array_keys(Access::SECTIONS) as $key) {
            $permissions = [...$permissions, ...((array) ($data["perm_{$key}"] ?? []))];
            unset($data["perm_{$key}"]);
        }

        $valid = array_values(array_intersect($permissions, Access::all()));
        foreach ($valid as $permission) {
            abort_unless(self::actorHolds($permission), 403, 'You cannot give a permission you do not have.');
        }

        return [$data, $valid];
    }

    /** @return array<string, array<int, string>> */
    public static function fillPermissions(Role $role): array
    {
        $held = $role->permissions->pluck('name');

        return collect(array_keys(Access::SECTIONS))
            ->mapWithKeys(fn (string $key) => ["perm_{$key}" => $held->filter(fn ($p) => str_starts_with($p, "{$key}."))->values()->all()])
            ->all();
    }
}
