<?php

namespace App\Filament\Resources\Enquiries\Pages;

use App\Filament\Resources\Enquiries\EnquiryResource;
use App\Models\Enquiry;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewEnquiry extends ViewRecord
{
    protected static string $resource = EnquiryResource::class;

    public function getTitle(): string
    {
        return "{$this->getRecord()->type} enquiry from {$this->getRecord()->name}";
    }

    protected function getHeaderActions(): array
    {
        /** @var Enquiry $enquiry */
        $enquiry = $this->getRecord();

        return [
            Action::make('reply')
                ->label('Reply by email')
                ->color('gray')
                ->url('mailto:'.$enquiry->email.'?subject='.rawurlencode('Re: your '.strtolower($enquiry->type).' enquiry')),
            Action::make('handled')
                ->label('Mark handled')
                ->visible(fn () => $enquiry->status === 'new' && auth()->user()?->can('enquiries.edit'))
                ->action(function () use ($enquiry) {
                    abort_unless(auth()->user()?->can('enquiries.edit'), 403);
                    $enquiry->forceFill(['status' => 'handled', 'handled_by' => auth()->id(), 'handled_at' => now()])->save();
                    Notification::make()->title('Marked handled')->success()->send();
                }),
        ];
    }
}
