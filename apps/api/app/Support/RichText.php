<?php

namespace App\Support;

use Filament\Forms\Components\RichEditor\RichContentRenderer;

/**
 * Rich text written in the panel's editors, and the bridge from the older
 * "array of paragraphs" format it replaced.
 *
 * Editors store HTML. The API never emits it raw: everything goes through
 * Filament's renderer, which parses it against the editor's schema and then
 * runs Symfony's HtmlSanitizer, so a pasted <script> cannot reach the site.
 */
class RichText
{
    /** Sanitised HTML for the API, or null when there is nothing to show. */
    public static function html(?string $html): ?string
    {
        if (blank(strip_tags((string) $html, '<img>'))) {
            return null;
        }

        return RichContentRenderer::make($html)
            ->fileAttachmentsDisk('public')
            ->fileAttachmentsVisibility('public')
            ->toHtml();
    }

    /** Plain text, for reading time and search. */
    public static function text(?string $html): string
    {
        return trim(preg_replace('/\s+/', ' ', strip_tags(str_replace('>', '> ', (string) $html))));
    }

    /**
     * Converts the legacy paragraph list to HTML. A paragraph starting with
     * "## " was a subheading.
     *
     * @param  array<int, string>|string|null  $paragraphs
     */
    public static function fromParagraphs(array|string|null $paragraphs): ?string
    {
        if (is_string($paragraphs)) {
            $paragraphs = preg_split('/\R{2,}/', $paragraphs) ?: [];
        }

        $blocks = collect($paragraphs ?? [])
            ->map(fn ($p) => trim((string) $p))
            ->filter()
            ->map(fn (string $p) => str_starts_with($p, '## ')
                ? '<h2>'.e(substr($p, 3)).'</h2>'
                : '<p>'.e($p).'</p>');

        return $blocks->isEmpty() ? null : $blocks->implode('');
    }
}
