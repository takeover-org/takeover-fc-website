<?php

namespace App\Filament\Resources\WebsitePages\Schemas;

use App\Filament\Forms\ClubFields;
use App\Models\WebsitePage;
use App\Support\PageContent;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Builds a page's form from App\Support\PageContent: one section per block,
 * in the order the block appears on the page.
 */
class WebsitePageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components(fn (?WebsitePage $record) => $record ? [
            Group::make()
                ->statePath('content')
                ->columnSpanFull()
                ->schema(array_map(
                    fn (string $key) => self::block($record->slug, $key),
                    PageContent::blockKeys($record->slug),
                )),
        ] : []);
    }

    private static function block(string $page, string $key): Section
    {
        [$type, $label, $help, $fields, $fixed] = PageContent::block($page, $key);
        $directory = "pages/{$page}";

        $input = match ($type) {
            'text' => Textarea::make($key)->hiddenLabel()->rows(4)->required()->maxLength(1200),
            'paragraphs' => Repeater::make($key)->hiddenLabel()
                ->simple(Textarea::make('text')->rows(3)->required()->maxLength(1500))
                ->reorderable()->addActionLabel('Add a paragraph')->minItems(1),
            'list' => Repeater::make($key)->hiddenLabel()
                ->simple(TextInput::make('text')->required()->maxLength(200))
                ->reorderable()->addActionLabel('Add a line')->grid(2),
            'items' => Repeater::make($key)->hiddenLabel()
                ->schema(self::fields($fields, $directory))
                ->columns(2)
                ->reorderable($fixed === [])
                ->addable($fixed === [])
                ->deletable($fixed === [])
                ->collapsible()
                ->itemLabel(fn (array $state) => $state[array_key_first($fields)] ?? null)
                ->addActionLabel('Add an item'),
            'group' => Group::make()->statePath($key)->columns(2)->schema(self::fields($fields, $directory)),
        };

        return Section::make($label)
            ->description($help)
            ->collapsible()
            ->schema([$input]);
    }

    /**
     * @param  array<string, array{0: string, 1: string}>  $fields
     * @return array<int, Field|Component>
     */
    private static function fields(array $fields, string $directory): array
    {
        return collect($fields)->map(fn (array $f, string $name) => match ($f[0]) {
            'line' => TextInput::make($name)->label($f[1])->required()->maxLength(200),
            'passage' => Textarea::make($name)->label($f[1])->rows(3)->maxLength(1500)->columnSpanFull(),
            'link' => TextInput::make($name)->label($f[1])->maxLength(255)
                ->rule('regex:~^(/|https?://|mailto:|tel:)~')
                ->helperText('A page on this site (/contact) or a full link (https://…).'),
            'image' => ClubFields::image($name, $directory)->label($f[1])->columnSpanFull(),
            'list' => Repeater::make($name)->label($f[1])
                ->simple(TextInput::make('text')->required()->maxLength(200))
                ->reorderable()->addActionLabel('Add a line')->columnSpanFull(),
        })->values()->all();
    }
}
