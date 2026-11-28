<?php

namespace App\Filament\Forms;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Str;

/**
 * The field types every content form shares, configured once so the editor
 * and the image fields behave the same everywhere in the panel.
 */
class ClubFields
{
    /** 8 MB: a full-resolution phone photo fits; the site optimises on delivery. */
    public const MAX_IMAGE_KB = 8192;

    public const IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/avif'];

    /** A rich editor: headings, emphasis, lists, links, quotes and inline photos. */
    public static function richText(string $name, string $directory): RichEditor
    {
        return RichEditor::make($name)
            ->toolbarButtons([
                ['h2', 'h3'],
                ['bold', 'italic', 'underline', 'link'],
                ['bulletList', 'orderedList', 'blockquote'],
                ['attachFiles', 'horizontalRule'],
                ['undo', 'redo'],
            ])
            ->fileAttachmentsDisk('public')
            ->fileAttachmentsDirectory("{$directory}/inline")
            ->fileAttachmentsVisibility('public')
            ->fileAttachmentsAcceptedFileTypes(self::IMAGE_TYPES)
            ->fileAttachmentsMaxSize(self::MAX_IMAGE_KB)
            ->extraInputAttributes(['style' => 'min-height: 16rem'])
            ->columnSpanFull();
    }

    /** One photo, uploaded or replaced, with a crop tool. */
    public static function image(string $name, string $directory): FileUpload
    {
        return FileUpload::make($name)
            ->image()
            ->imageEditor()
            ->imageEditorAspectRatioOptions([null, '16:9', '4:3', '1:1', '4:5'])
            ->disk('public')
            ->directory($directory)
            ->visibility('public')
            ->acceptedFileTypes(self::IMAGE_TYPES)
            ->maxSize(self::MAX_IMAGE_KB)
            ->downloadable()
            ->openable()
            ->helperText('JPG, PNG, WebP or AVIF, up to 8 MB. Drop a new file on it to replace it.');
    }

    /** Several photos in an order the editor controls. */
    public static function gallery(string $name, string $directory): FileUpload
    {
        return self::image($name, $directory)
            ->multiple()
            ->reorderable()
            ->appendFiles()
            ->panelLayout('grid')
            ->maxFiles(40)
            ->helperText('Drag to reorder. Up to 40 photos, 8 MB each.');
    }

    /** A URL slug that follows the title until someone edits it by hand. */
    public static function slug(string $from = 'name'): TextInput
    {
        return TextInput::make('slug')
            ->label('Web address')
            ->prefix('/')
            ->required()
            ->maxLength(160)
            ->alphaDash()
            ->unique(ignoreRecord: true)
            ->helperText('Used in the page link. Changing it breaks links people have already shared.');
    }

    /** Wire onto the title field so a new record gets a slug automatically. */
    public static function fillSlug(): \Closure
    {
        return function (?string $state, Set $set, Get $get, ?string $operation) {
            if ($operation === 'create' && filled($state)) {
                $set('slug', Str::slug($state));
            }
        };
    }
}
