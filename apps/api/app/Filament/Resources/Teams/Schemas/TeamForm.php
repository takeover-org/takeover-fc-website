<?php

namespace App\Filament\Resources\Teams\Schemas;

use App\Filament\Forms\ClubFields;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TeamForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])->columnSpanFull()->schema([
                Group::make()->columnSpan(['lg' => 2])->schema([
                    Section::make('Team')->columns(2)->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(120),
                        TextInput::make('short_name')
                            ->label('Short name')
                            ->required()
                            ->maxLength(40),
                        TextInput::make('age_group')
                            ->label('Age group')
                            ->required()
                            ->maxLength(40),
                        Select::make('status')
                            ->options(['active' => 'Playing now', 'planned' => 'Planned'])
                            ->required()
                            ->native(false),
                        Textarea::make('summary')
                            ->helperText('One line, shown on team cards.')
                            ->rows(2)
                            ->required()
                            ->maxLength(240)
                            ->columnSpanFull(),
                        ClubFields::richText('description_html', 'teams')
                            ->label('About the team'),
                    ]),
                ]),

                Group::make()->columnSpan(['lg' => 1])->schema([
                    Section::make('Team photo')->schema([
                        ClubFields::image('image', 'teams')->hiddenLabel(),
                        TextInput::make('image_alt')
                            ->label('Describe the photo')
                            ->maxLength(200),
                    ]),
                    Section::make('Settings')->schema([
                        TextInput::make('slug')
                            ->label('Team code')
                            ->disabled()
                            ->dehydrated(false)
                            ->helperText('Fixed. The website uses it to group players and fixtures.'),
                        TextInput::make('sort_order')
                            ->label('Order on the Teams page')
                            ->integer()
                            ->default(0),
                    ]),
                ]),
            ]),
        ]);
    }
}
