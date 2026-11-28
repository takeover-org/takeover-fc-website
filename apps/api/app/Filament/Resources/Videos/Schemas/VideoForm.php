<?php

namespace App\Filament\Resources\Videos\Schemas;

use App\Filament\Forms\ClubFields;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class VideoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])->columnSpanFull()->schema([
                Group::make()->columnSpan(['lg' => 2])->schema([
                    Section::make('Video')->columns(2)->schema([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(160)
                            ->live(onBlur: true)
                            ->afterStateUpdated(ClubFields::fillSlug())
                            ->columnSpanFull(),
                        TextInput::make('youtube_id')
                            ->label('YouTube link')
                            ->helperText('Paste the full YouTube link; only the video code is kept.')
                            ->maxLength(200)
                            ->dehydrateStateUsing(fn (?string $state) => self::youtubeId($state)),
                        TextInput::make('category')
                            ->required()
                            ->maxLength(60)
                            ->datalist(['Match highlights', 'Training', 'Interviews', 'Community', 'Behind the scenes']),
                        TextInput::make('duration')
                            ->placeholder('e.g. 3:45')
                            ->maxLength(10),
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
                            ->default(true),
                        TextInput::make('sort_order')
                            ->label('Order on the Videos page')
                            ->integer()
                            ->default(0),
                        ClubFields::slug('title'),
                    ]),
                    Section::make('Thumbnail')->schema([
                        ClubFields::image('thumbnail', 'videos')->hiddenLabel()->required(),
                    ]),
                ]),
            ]),
        ]);
    }

    /** Accepts a youtu.be link, a watch?v= link, a shorts link or a bare id. */
    public static function youtubeId(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if (preg_match('~(?:youtu\.be/|v=|/shorts/|/embed/)([A-Za-z0-9_-]{11})~', $value, $m)) {
            return $m[1];
        }

        return preg_match('~^[A-Za-z0-9_-]{11}$~', $value) ? $value : null;
    }
}
