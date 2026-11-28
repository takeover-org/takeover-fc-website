<?php

namespace App\Filament\Resources\GalleryAlbums\Schemas;

use App\Filament\Forms\ClubFields;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/** The album itself. Its photos are managed in the Photos tab below the form. */
class GalleryAlbumForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])->columnSpanFull()->schema([
                Group::make()->columnSpan(['lg' => 2])->schema([
                    Section::make('Album')->schema([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(160)
                            ->live(onBlur: true)
                            ->afterStateUpdated(ClubFields::fillSlug()),
                        Textarea::make('description')
                            ->rows(3)
                            ->required()
                            ->maxLength(600),
                    ]),
                ]),
                Group::make()->columnSpan(['lg' => 1])->schema([
                    Section::make('Visibility')->schema([
                        Toggle::make('is_published')
                            ->label('Show on the website')
                            ->default(true),
                        TextInput::make('sort_order')
                            ->label('Order in the gallery')
                            ->integer()
                            ->default(0),
                        ClubFields::slug('title'),
                    ]),
                    Section::make('Cover photo')->schema([
                        ClubFields::image('cover', 'albums')->hiddenLabel()->required(),
                    ]),
                ]),
            ]),
        ]);
    }
}
