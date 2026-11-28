<?php

namespace App\Filament\Resources\WebsitePages;

use App\Filament\Concerns\AuthorizesBySection;
use App\Filament\Resources\WebsitePages\Pages\EditWebsitePage;
use App\Filament\Resources\WebsitePages\Pages\ListWebsitePages;
use App\Filament\Resources\WebsitePages\Schemas\WebsitePageForm;
use App\Models\WebsitePage;
use App\Support\PageContent;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * The website's own pages. The set of pages is fixed by the site, so pages
 * are edited here but never added or removed.
 */
class WebsitePageResource extends Resource
{
    use AuthorizesBySection;

    protected static string $section = 'pages';

    protected static ?string $model = WebsitePage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|\UnitEnum|null $navigationGroup = 'The Club';

    protected static ?int $navigationSort = 0;

    protected static ?string $navigationLabel = 'Website pages';

    protected static ?string $modelLabel = 'page';

    protected static ?string $slug = 'website-pages';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return WebsitePageForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        $order = array_keys(PageContent::PAGES);

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('editor'))
            ->defaultSort(fn ($query) => $query->orderByRaw(
                'CASE slug '.collect($order)->map(fn ($s, $i) => "WHEN '{$s}' THEN {$i}")->implode(' ').' END'
            ))
            ->paginated(false)
            ->recordUrl(fn (WebsitePage $record) => static::canEdit($record) ? static::getUrl('edit', ['record' => $record]) : null)
            ->columns([
                TextColumn::make('title')
                    ->label('Page')
                    ->weight('semibold')
                    ->icon(fn (WebsitePage $record) => PageContent::PAGES[$record->slug][1] ?? null)
                    ->description(fn (WebsitePage $record) => count(PageContent::blockKeys($record->slug)).' editable sections'),
                TextColumn::make('updated_at')
                    ->label('Last changed')
                    ->since()
                    ->description(fn (WebsitePage $record) => $record->editor?->name),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWebsitePages::route('/'),
            'edit' => EditWebsitePage::route('/{record}/edit'),
        ];
    }
}
