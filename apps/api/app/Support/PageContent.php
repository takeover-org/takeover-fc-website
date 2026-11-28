<?php

namespace App\Support;

use App\Models\WebsitePage;

/**
 * Every editable block of text on the website's own pages, and its shape.
 *
 * The panel's "Website pages" forms, the seeder and the API all read this one
 * list. A block's key matches the export name the site used in
 * apps/web/src/content/*.ts, so the frontend can swap a static import for the
 * API value without renaming anything.
 *
 * Block types:
 *   text        one passage
 *   paragraphs  a list of passages
 *   list        a list of short lines
 *   items       a list of cards, each with the given fields
 *   group       one card with the given fields
 *
 * Field kinds: line, passage, image, link, list.
 * 'fixed' => true on an items block keeps its count and order-critical keys
 * (the website's forms depend on them): editors change the words only.
 */
class PageContent
{
    public const PAGES = [
        'home' => ['Home', 'heroicon-o-home', [
            'whoWeAre' => ['paragraphs', 'Who we are', 'The introduction under the homepage headline.'],
            'impactPillars' => ['list', 'What the club stands for', 'Short phrases in the homepage band.'],
        ]],
        'club' => ['The club', 'heroicon-o-flag', [
            'mission' => ['text', 'Mission'],
            'vision' => ['text', 'Vision', 'Also quoted on the homepage.'],
            'aboutTheClub' => ['paragraphs', 'About the club'],
            'creativityStatement' => ['paragraphs', 'Why "Creatives"'],
            'values' => ['items', 'Values', null, ['title' => ['line', 'Value'], 'description' => ['passage', 'What it means']]],
            'timeline' => ['items', 'Our story so far', 'Shown on the homepage and The club page.', [
                'marker' => ['line', 'When'],
                'title' => ['line', 'Title'],
                'description' => ['passage', 'What happened'],
                'image' => ['image', 'Photo'],
                'imageAlt' => ['line', 'Describe the photo'],
            ]],
            'brandStory' => ['paragraphs', 'The brand story'],
            'takeoverLanguage' => ['items', 'The Takeover language', null, ['phrase' => ['line', 'Phrase'], 'meaning' => ['passage', 'Meaning']]],
            'communities' => ['list', 'Communities we serve', 'Used across the site wherever communities are named.'],
        ]],
        'community' => ['Community', 'heroicon-o-user-group', [
            'communityIntro' => ['paragraphs', 'Introduction'],
            'impactAreas' => ['items', 'Where we make a difference', null, ['title' => ['line', 'Area'], 'description' => ['passage', 'Description']]],
        ]],
        'academy' => ['Academy', 'heroicon-o-academic-cap', [
            'academySections' => ['items', 'Academy sections', null, ['title' => ['line', 'Heading'], 'description' => ['passage', 'Text']]],
        ]],
        'girls-football' => ['Girls\' football', 'heroicon-o-sparkles', [
            'girlsFootball' => ['group', 'Girls\' football', null, [
                'status' => ['line', 'Status line'],
                'statement' => ['passage', 'Statement'],
                'ambitions' => ['list', 'Ambitions'],
            ]],
        ]],
        'partners' => ['Partners', 'heroicon-o-hand-raised', [
            'partnershipAreas' => ['list', 'Areas we partner in'],
            'collaborations' => ['items', 'Collaborations', 'Only list partners who have agreed to be named.', [
                'name' => ['line', 'Name'], 'relationship' => ['line', 'Relationship'], 'description' => ['passage', 'Description'],
            ]],
            'partnershipProcess' => ['items', 'How partnering works', null, [
                'step' => ['line', 'Step'], 'title' => ['line', 'Title'], 'description' => ['passage', 'Description'],
            ]],
        ]],
        'partner-with-us' => ['Partner with us', 'heroicon-o-briefcase', [
            'whyPartner' => ['items', 'Why partner with us', null, ['title' => ['line', 'Reason'], 'description' => ['passage', 'Description']]],
            'partnershipSupports' => ['list', 'What a partnership supports'],
        ]],
        'support' => ['Support the club', 'heroicon-o-heart', [
            'supportOptions' => ['items', 'Ways to support', null, [
                'title' => ['line', 'Title'], 'description' => ['passage', 'Description'], 'detail' => ['passage', 'Detail'],
                'cta' => ['line', 'Button label'], 'href' => ['link', 'Button link'],
            ]],
        ]],
        'join' => ['Join the club', 'heroicon-o-user-plus', [
            'joinOptions' => ['items', 'Ways to join', 'Each one opens its own enquiry form, so they can be reworded but not added or removed.', [
                'title' => ['line', 'Title'], 'description' => ['passage', 'Description'], 'detail' => ['passage', 'Detail'],
            ], 'fixed' => ['id', 'enquiryType']],
        ]],
        'gallery' => ['Gallery', 'heroicon-o-photo', [
            'plannedAlbums' => ['items', 'Albums coming soon', 'Shown until real albums are published.', ['title' => ['line', 'Title'], 'description' => ['passage', 'Description']]],
        ]],
        'videos' => ['Videos', 'heroicon-o-film', [
            'videoCategories' => ['list', 'Video categories'],
        ]],
        'media' => ['Media and press', 'heroicon-o-newspaper', [
            'mediaFacts' => ['items', 'Club facts for the press', null, ['label' => ['line', 'Fact'], 'value' => ['line', 'Value']]],
            'mediaAssets' => ['items', 'Press downloads', null, [
                'title' => ['line', 'Title'], 'description' => ['passage', 'Description'], 'href' => ['link', 'File link'], 'format' => ['line', 'Format'],
            ]],
            'brandGuidelines' => ['list', 'Brand guidelines'],
        ]],
    ];

    /** @return array{0: string, 1: string, 2: ?string, 3: array<string, array{0: string, 1: string}>, 4: array<int, string>} [type, label, help, fields, fixed keys] */
    public static function block(string $page, string $key): array
    {
        $b = self::PAGES[$page][2][$key];

        return [$b[0], $b[1], $b[2] ?? null, $b[3] ?? [], $b['fixed'] ?? []];
    }

    /** @return array<int, string> */
    public static function blockKeys(string $page): array
    {
        return array_keys(self::PAGES[$page][2]);
    }

    /**
     * The page's content with images resolved to URLs, ready for the API.
     *
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    public static function present(string $page, array $content): array
    {
        $out = [];

        foreach (self::blockKeys($page) as $key) {
            [$type, , , $fields] = self::block($page, $key);
            $value = $content[$key] ?? null;

            $imageFields = array_keys(array_filter($fields, fn ($f) => $f[0] === 'image'));
            $resolve = function (array $item) use ($imageFields) {
                foreach ($imageFields as $f) {
                    $item[$f] = Media::url($item[$f] ?? null);
                }

                return $item;
            };

            $out[$key] = match ($type) {
                'text' => (string) ($value ?? ''),
                'paragraphs', 'list' => array_values(array_filter((array) $value, 'filled')),
                'items' => array_values(array_map($resolve, (array) $value)),
                'group' => $resolve((array) $value),
            };
        }

        return $out;
    }

    /**
     * Creates any page that does not exist yet, filled from the shipped seed.
     * Never touches a page that already exists, so edits are never lost.
     */
    public static function seedMissing(): void
    {
        $seed = json_decode((string) file_get_contents(database_path('seeders/data/pages.json')), true) ?: [];

        foreach (self::PAGES as $slug => [$title]) {
            WebsitePage::firstOrCreate(
                ['slug' => $slug],
                ['title' => $title, 'content' => array_intersect_key($seed, array_flip(self::blockKeys($slug)))],
            );
        }
    }
}
