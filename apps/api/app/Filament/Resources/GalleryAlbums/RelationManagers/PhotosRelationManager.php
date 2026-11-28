<?php

namespace App\Filament\Resources\GalleryAlbums\RelationManagers;

use App\Filament\Forms\ClubFields;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * The photos inside an album. "Upload photos" takes a whole batch at once;
 * each photo can then be given a description, captioned, replaced or
 * dragged into order.
 */
class PhotosRelationManager extends RelationManager
{
    protected static string $relationship = 'photos';

    protected static ?string $title = 'Photos';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            ClubFields::image('src', 'albums')
                ->label('Photo')
                ->required()
                ->columnSpanFull(),
            TextInput::make('alt')
                ->label('Describe the photo')
                ->helperText('Read aloud to people who cannot see it.')
                ->required()
                ->maxLength(255),
            TextInput::make('caption')
                ->maxLength(255),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('alt')
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('src')
                    ->label('')
                    ->disk('public')
                    ->imageHeight(64),
                TextColumn::make('alt')
                    ->label('Description')
                    ->wrap()
                    ->searchable(),
                TextColumn::make('caption')
                    ->placeholder('No caption')
                    ->wrap(),
            ])
            ->headerActions([
                $this->uploadBatchAction(),
                CreateAction::make()->label('Add one photo'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    private function uploadBatchAction(): Action
    {
        return Action::make('uploadBatch')
            ->label('Upload photos')
            ->icon('heroicon-m-arrow-up-tray')
            ->modalWidth('3xl')
            ->schema([
                ClubFields::gallery('files', 'albums')
                    ->label('Photos')
                    ->required(),
                TextInput::make('alt')
                    ->label('Description for all of them')
                    ->helperText('You can refine each one afterwards.')
                    ->default(fn () => $this->getOwnerRecord()->title)
                    ->required()
                    ->maxLength(255),
            ])
            ->action(function (array $data): void {
                $album = $this->getOwnerRecord();
                $next = (int) $album->photos()->max('sort_order');

                foreach ($data['files'] as $path) {
                    $album->photos()->create([
                        'src' => $path,
                        'alt' => $data['alt'],
                        'sort_order' => ++$next,
                    ]);
                }

                Notification::make()
                    ->title(count($data['files']).' photos added')
                    ->success()
                    ->send();
            });
    }
}
