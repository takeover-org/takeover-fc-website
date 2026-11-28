<?php

namespace App\Filament\Resources\Players\Schemas;

use App\Filament\Forms\ClubFields;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * A player profile. Every field matches what the player page shows, in the
 * order it shows it; the long text is a rich editor and the photos are real
 * uploads, so nothing here can change the shape the website reads.
 */
class PlayerForm
{
    public const POSITIONS = ['Goalkeeper' => 'Goalkeeper', 'Defender' => 'Defender', 'Midfielder' => 'Midfielder', 'Forward' => 'Forward'];

    public const STATUSES = ['active' => 'Active', 'academy' => 'Academy', 'injured' => 'Injured', 'graduate' => 'Graduate'];

    public const FEET = ['Right' => 'Right', 'Left' => 'Left', 'Both' => 'Both'];

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])->columnSpanFull()->schema([
                Group::make()->columnSpan(['lg' => 2])->schema([
                    Section::make('Player')
                        ->columns(2)
                        ->schema([
                            TextInput::make('name')
                                ->required()
                                ->maxLength(120)
                                ->live(onBlur: true)
                                ->afterStateUpdated(ClubFields::fillSlug()),
                            TextInput::make('alias')
                                ->label('Known as')
                                ->maxLength(60),
                            Select::make('team_id')
                                ->label('Team')
                                ->relationship('team', 'name')
                                ->required()
                                ->native(false),
                            Select::make('position')
                                ->options(self::POSITIONS)
                                ->required()
                                ->native(false),
                            TextInput::make('number')
                                ->label('Shirt number')
                                ->integer()
                                ->minValue(1)
                                ->maxValue(99),
                            TextInput::make('role')
                                ->label('Role in the squad')
                                ->placeholder('e.g. Captain')
                                ->maxLength(80),
                            TextInput::make('age_group')
                                ->label('Age group')
                                ->required()
                                ->placeholder('e.g. Under-17')
                                ->maxLength(40),
                            TextInput::make('nationality')
                                ->required()
                                ->default('Ugandan')
                                ->maxLength(60),
                        ]),

                    Section::make('Profile')
                        ->description('The story on the player page.')
                        ->schema([
                            ClubFields::richText('bio_html', 'players')
                                ->label('Biography')
                                ->required(),

                            Group::make()->statePath('quote')->columns(3)->schema([
                                Textarea::make('text')
                                    ->label('Quote')
                                    ->rows(2)
                                    ->maxLength(300)
                                    ->columnSpan(2),
                                TextInput::make('attribution')
                                    ->label('Said by')
                                    ->maxLength(80),
                            ]),
                        ]),

                    Section::make('Football journey')
                        ->description('Milestones, oldest first.')
                        ->collapsible()
                        ->schema([
                            Repeater::make('journey')
                                ->hiddenLabel()
                                ->schema([
                                    TextInput::make('label')
                                        ->label('When')
                                        ->placeholder('e.g. 2024')
                                        ->required()
                                        ->maxLength(40),
                                    Textarea::make('detail')
                                        ->label('What happened')
                                        ->rows(2)
                                        ->required()
                                        ->maxLength(400),
                                ])
                                ->columns(1)
                                ->reorderable()
                                ->collapsible()
                                ->itemLabel(fn (array $state) => $state['label'] ?? null)
                                ->defaultItems(0)
                                ->addActionLabel('Add a milestone'),
                        ]),

                    Section::make('Achievements')
                        ->collapsible()
                        ->schema([
                            Repeater::make('achievements')
                                ->hiddenLabel()
                                ->simple(TextInput::make('achievement')->required()->maxLength(160))
                                ->reorderable()
                                ->defaultItems(0)
                                ->addActionLabel('Add an achievement'),
                        ]),

                    Section::make('Photo gallery')
                        ->collapsible()
                        ->schema([
                            ClubFields::gallery('gallery', 'players/gallery')->hiddenLabel(),
                        ]),
                ]),

                Group::make()->columnSpan(['lg' => 1])->schema([
                    Section::make('Visibility')
                        ->schema([
                            Toggle::make('is_published')
                                ->label('Show on the website')
                                ->default(true),
                            Select::make('status')
                                ->options(self::STATUSES)
                                ->default('active')
                                ->required()
                                ->native(false),
                            TextInput::make('sort_order')
                                ->label('Order in the squad list')
                                ->integer()
                                ->default(0)
                                ->helperText('Lower numbers appear first.'),
                            ClubFields::slug(),
                        ]),

                    Section::make('Portrait')
                        ->schema([
                            ClubFields::image('photo', 'players')->hiddenLabel(),
                            TextInput::make('photo_alt')
                                ->label('Describe the photo')
                                ->helperText('Read aloud to people who cannot see it.')
                                ->maxLength(200),
                        ]),

                    Section::make('Details')
                        ->schema([
                            Select::make('preferred_foot')
                                ->label('Preferred foot')
                                ->options(self::FEET)
                                ->native(false),
                            TextInput::make('height')
                                ->placeholder('e.g. 1.78 m')
                                ->maxLength(20),
                            TextInput::make('school')
                                ->maxLength(160),
                        ]),

                    Section::make('Season statistics')
                        ->statePath('stats')
                        ->columns(2)
                        ->schema([
                            TextInput::make('appearances')->integer()->minValue(0),
                            TextInput::make('goals')->integer()->minValue(0),
                            TextInput::make('assists')->integer()->minValue(0),
                            TextInput::make('cleanSheets')->label('Clean sheets')->integer()->minValue(0),
                        ]),
                ]),
            ]),
        ]);
    }
}
