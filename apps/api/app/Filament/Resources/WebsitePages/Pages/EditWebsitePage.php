<?php

namespace App\Filament\Resources\WebsitePages\Pages;

use App\Filament\Resources\WebsitePages\WebsitePageResource;
use App\Support\PageContent;
use Filament\Resources\Pages\EditRecord;

class EditWebsitePage extends EditRecord
{
    protected static string $resource = WebsitePageResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->title;
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    /**
     * Only the blocks this page defines are saved, and fixed keys (which the
     * website's forms depend on) are restored from the stored copy.
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $page = $this->getRecord();
        $stored = $page->content ?? [];
        $content = [];

        foreach (PageContent::blockKeys($page->slug) as $key) {
            $content[$key] = $data['content'][$key] ?? null;
            $fixed = PageContent::block($page->slug, $key)[4];

            if ($fixed !== []) {
                $content[$key] = array_values(array_map(
                    fn ($item, $original) => [...$item, ...array_intersect_key((array) $original, array_flip($fixed))],
                    array_values((array) $content[$key]),
                    array_values((array) ($stored[$key] ?? [])),
                ));
            }
        }

        return ['content' => $content, 'updated_by' => auth()->id()];
    }
}
