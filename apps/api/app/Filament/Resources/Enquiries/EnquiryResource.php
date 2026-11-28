<?php

namespace App\Filament\Resources\Enquiries;

use App\Filament\Concerns\AuthorizesBySection;
use App\Filament\Resources\Enquiries\Pages\ListEnquiries;
use App\Filament\Resources\Enquiries\Pages\ViewEnquiry;
use App\Models\Enquiry;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Messages from the website's forms. Read-only: an enquiry is never edited
 * or deleted, only marked handled.
 */
class EnquiryResource extends Resource
{
    use AuthorizesBySection;

    protected static string $section = 'enquiries';

    protected static ?string $model = Enquiry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static string|\UnitEnum|null $navigationGroup = 'More';

    protected static ?int $navigationSort = -1;

    protected static ?string $navigationLabel = 'Enquiries';

    protected static ?string $modelLabel = 'enquiry';

    public static function getNavigationBadge(): ?string
    {
        $new = Enquiry::where('status', 'new')->count();

        return $new > 0 ? (string) $new : null;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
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

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->weight('semibold')
                    ->searchable()
                    ->description(fn (Enquiry $r) => str($r->message)->limit(70)),
                TextColumn::make('type')->badge()->color('gray'),
                TextColumn::make('email')->searchable()->toggleable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => $state === 'new' ? 'New' : 'Handled')
                    ->color(fn (string $state) => $state === 'new' ? 'warning' : 'success'),
                TextColumn::make('created_at')
                    ->label('Received')
                    ->dateTime('j M Y, H:i', 'Africa/Kampala')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(['new' => 'New', 'handled' => 'Handled'])->default('new'),
                SelectFilter::make('type')->options(array_combine(Enquiry::TYPES, Enquiry::TYPES)),
            ])
            ->recordActions([ViewAction::make()]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])->columnSpanFull()->schema([
                Section::make('Message')->columnSpan(['lg' => 2])->schema([
                    TextEntry::make('message')->hiddenLabel()->prose(),
                ]),
                Section::make('From')->schema([
                    TextEntry::make('name'),
                    TextEntry::make('email')->copyable(),
                    TextEntry::make('phone')->placeholder('Not given')->copyable(),
                    TextEntry::make('organisation')->placeholder('Not given'),
                    TextEntry::make('type'),
                    TextEntry::make('created_at')->label('Received')->dateTime('j M Y, H:i', 'Africa/Kampala'),
                    TextEntry::make('routed_to')->label('Emailed to'),
                    TextEntry::make('notified_at')->label('Club email sent')->dateTime('j M, H:i', 'Africa/Kampala')->placeholder('Not sent: check the mail settings'),
                    TextEntry::make('handled_at')->label('Handled')->dateTime('j M, H:i', 'Africa/Kampala')
                        ->formatStateUsing(fn ($state, Enquiry $r) => $state ? $state->setTimezone('Africa/Kampala')->format('j M, H:i').' by '.($r->handler?->name ?? 'someone') : null)
                        ->placeholder('Not yet'),
                ]),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEnquiries::route('/'),
            'view' => ViewEnquiry::route('/{record}'),
        ];
    }
}
