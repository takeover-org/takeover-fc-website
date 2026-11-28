<?php

namespace App\Filament\Resources\Articles\Schemas;

use App\Filament\Forms\ClubFields;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/** A news article: write on the left, publish from the right. */
class ArticleForm
{
    /** Matches ArticleCategory in apps/web/src/lib/types.ts. */
    public const CATEGORIES = [
        'Club News', 'Match Reports', 'Player Stories', 'Community',
        'Academy', 'Partnerships', 'Opinion', 'Announcements',
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])->columnSpanFull()->schema([
                Group::make()->columnSpan(['lg' => 2])->schema([
                    Section::make('Article')->schema([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(160)
                            ->live(onBlur: true)
                            ->afterStateUpdated(ClubFields::fillSlug()),
                        Textarea::make('excerpt')
                            ->label('Summary')
                            ->helperText('One or two sentences. Shown on news cards and when the link is shared.')
                            ->rows(2)
                            ->required()
                            ->maxLength(320),
                        ClubFields::richText('body_html', 'articles')
                            ->label('Story')
                            ->required(),
                    ]),
                ]),

                Group::make()->columnSpan(['lg' => 1])->schema([
                    Section::make('Publishing')->schema([
                        Toggle::make('is_published')
                            ->label('Published')
                            ->helperText('Off keeps it as a draft nobody can see.'),
                        Toggle::make('featured')
                            ->label('Feature on the homepage'),
                        DatePicker::make('published_at')
                            ->label('Date')
                            ->native(false)
                            ->displayFormat('j M Y')
                            ->default(now())
                            ->required(),
                        TextInput::make('author')
                            ->required()
                            ->default(fn () => auth()->user()?->name)
                            ->maxLength(120),
                        Select::make('category')
                            ->options(array_combine(self::CATEGORIES, self::CATEGORIES))
                            ->required()
                            ->native(false),
                        TagsInput::make('tags')
                            ->placeholder('Add a tag and press Enter')
                            ->reorderable(),
                        ClubFields::slug('title'),
                    ]),

                    Section::make('Featured photo')->schema([
                        ClubFields::image('featured_image', 'articles')
                            ->hiddenLabel()
                            ->required(),
                        TextInput::make('featured_image_alt')
                            ->label('Describe the photo')
                            ->required()
                            ->maxLength(200),
                    ]),
                ]),
            ]),
        ]);
    }
}
