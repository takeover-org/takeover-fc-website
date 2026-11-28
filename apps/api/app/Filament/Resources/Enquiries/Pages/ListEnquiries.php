<?php

namespace App\Filament\Resources\Enquiries\Pages;

use App\Filament\Resources\Enquiries\EnquiryResource;
use Filament\Resources\Pages\ListRecords;

class ListEnquiries extends ListRecords
{
    protected static string $resource = EnquiryResource::class;

    public function getSubheading(): ?string
    {
        return 'Messages sent through the website. Each is also emailed to the club inbox.';
    }
}
