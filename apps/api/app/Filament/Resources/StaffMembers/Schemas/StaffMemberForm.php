<?php

namespace App\Filament\Resources\StaffMembers\Schemas;

use App\Filament\Forms\ClubFields;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class StaffMemberForm
{
    /** Matches StaffMember['department'] in apps/web/src/lib/types.ts. */
    public const DEPARTMENTS = ['Leadership', 'Technical', 'Administration', 'Medical', 'Support'];

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])->columnSpanFull()->schema([
                Group::make()->columnSpan(['lg' => 2])->schema([
                    Section::make('Staff member')->columns(2)->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(120)
                            ->live(onBlur: true)
                            ->afterStateUpdated(ClubFields::fillSlug()),
                        TextInput::make('position')
                            ->label('Job title')
                            ->required()
                            ->maxLength(120),
                        Select::make('department')
                            ->options(array_combine(self::DEPARTMENTS, self::DEPARTMENTS))
                            ->required()
                            ->native(false),
                        ClubFields::richText('bio_html', 'staff')
                            ->label('Biography'),
                    ]),
                    Section::make('Responsibilities')->schema([
                        Repeater::make('responsibilities')
                            ->hiddenLabel()
                            ->simple(TextInput::make('item')->required()->maxLength(200))
                            ->reorderable()
                            ->defaultItems(0)
                            ->addActionLabel('Add a responsibility'),
                    ]),
                ]),

                Group::make()->columnSpan(['lg' => 1])->schema([
                    Section::make('Visibility')->schema([
                        Toggle::make('is_published')
                            ->label('Show on the website')
                            ->default(true),
                        TextInput::make('sort_order')
                            ->label('Order on the Staff page')
                            ->integer()
                            ->default(0),
                        ClubFields::slug(),
                    ]),
                    Section::make('Portrait')->schema([
                        ClubFields::image('photo', 'staff')->hiddenLabel(),
                    ]),
                ]),
            ]),
        ]);
    }
}
