<?php

namespace App\Filament\Resources\Partners\Schemas;

use App\Filament\Forms\ClubFields;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PartnerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])->columnSpanFull()->schema([
                Group::make()->columnSpan(['lg' => 2])->schema([
                    Section::make('Partner')->columns(2)->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(160)
                            ->live(onBlur: true)
                            ->afterStateUpdated(ClubFields::fillSlug()),
                        TextInput::make('partnership_type')
                            ->label('Type of partnership')
                            ->required()
                            ->maxLength(80)
                            ->datalist(['Kit partner', 'Community partner', 'Education partner', 'Media partner', 'Sponsor']),
                        TextInput::make('website')
                            ->url()
                            ->prefixIcon('heroicon-m-globe-alt')
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Textarea::make('description')
                            ->rows(3)
                            ->required()
                            ->maxLength(600)
                            ->columnSpanFull(),
                    ]),
                ]),
                Group::make()->columnSpan(['lg' => 1])->schema([
                    Section::make('Visibility')->schema([
                        Toggle::make('is_published')
                            ->label('Show on the website')
                            ->helperText('Only switch on once the partner has agreed to be listed.'),
                        TextInput::make('sort_order')
                            ->label('Order on the Partners page')
                            ->integer()
                            ->default(0),
                        ClubFields::slug(),
                    ]),
                    Section::make('Logo')->schema([
                        ClubFields::image('logo', 'partners')
                            ->hiddenLabel()
                            ->imageEditor(false)
                            ->helperText('PNG with a transparent background works best. SVG is not accepted, because it can carry code.'),
                    ]),
                ]),
            ]),
        ]);
    }
}
