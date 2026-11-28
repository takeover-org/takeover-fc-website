<?php

namespace App\Filament\Resources\Roles\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RolesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount(['users', 'permissions']))
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->weight('semibold')
                    ->searchable()
                    ->description(fn ($record) => $record->description),
                TextColumn::make('users_count')
                    ->label('People')
                    ->numeric(),
                TextColumn::make('permissions_count')
                    ->label('Permissions')
                    ->numeric(),
                IconColumn::make('is_locked')
                    ->label('Protected')
                    ->boolean()
                    ->trueIcon('heroicon-m-lock-closed')
                    ->falseIcon(''),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
