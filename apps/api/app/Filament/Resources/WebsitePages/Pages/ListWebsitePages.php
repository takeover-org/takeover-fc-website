<?php

namespace App\Filament\Resources\WebsitePages\Pages;

use App\Filament\Resources\WebsitePages\WebsitePageResource;
use Filament\Resources\Pages\ListRecords;

class ListWebsitePages extends ListRecords
{
    protected static string $resource = WebsitePageResource::class;

    public function getSubheading(): ?string
    {
        return 'The words, lists and photos on the website\'s own pages. Changes appear on the site within a minute of saving.';
    }
}
