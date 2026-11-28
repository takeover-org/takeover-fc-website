<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\Role;
use App\Support\Access;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Account')->columns(2)->columnSpanFull()->schema([
                TextInput::make('name')
                    ->required()
                    ->maxLength(120),
                TextInput::make('email')
                    ->label('Email address')
                    ->email()
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(190),
                TextInput::make('password')
                    ->password()
                    ->revealable()
                    ->rule('min:12')
                    ->required(fn (string $operation) => $operation === 'create')
                    ->dehydrated(fn (?string $state) => filled($state))
                    ->helperText(fn (string $operation) => $operation === 'edit'
                        ? 'Leave empty to keep the current password.'
                        : 'At least 12 characters. Share it privately; they can change it after signing in.'),
                Select::make('roles')
                    ->label('Roles')
                    ->relationship('roles', 'name', modifyQueryUsing: fn ($query) => $query->with('permissions'))
                    ->getOptionLabelFromRecordUsing(fn (Role $record) => $record->name)
                    ->disableOptionWhen(fn (string $value) => ! Access::canGrant(
                        auth()->user(),
                        Role::with('permissions')->find($value) ?? new Role,
                    ))
                    ->multiple()
                    ->preload()
                    ->required()
                    ->helperText('What they can do is the sum of their roles. Edit roles under Roles and permissions.'),
                Toggle::make('is_active')
                    ->label('Can sign in')
                    ->default(true)
                    ->helperText('Switch off instead of deleting: their history is kept.'),
            ]),
        ]);
    }
}
