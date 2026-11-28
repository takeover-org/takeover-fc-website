<?php

namespace Tests\Feature;

use App\Filament\Resources\WebsitePages\Pages\EditWebsitePage;
use App\Filament\Resources\WebsitePages\WebsitePageResource;
use App\Models\WebsitePage;
use App\Support\PageContent;
use Filament\Forms\Components\Repeater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class WebsitePagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
    }

    public function test_every_page_is_seeded_with_the_words_the_site_shipped_with(): void
    {
        $this->assertSame(count(PageContent::PAGES), WebsitePage::count());

        $club = $this->getJson('/api/v1/pages/club')->assertOk();
        $this->assertNotEmpty($club->json('mission'));
        $this->assertCount(7, $club->json('values'));
        $this->assertStringContainsString('/storage/seed/', $club->json('timeline.0.image'));

        $this->getJson('/api/v1/pages')->assertOk()->assertJsonCount(count(PageContent::PAGES));
        $this->getJson('/api/v1/pages/not-a-page')->assertNotFound();
    }

    public function test_every_page_editor_renders(): void
    {
        $this->actingAs($this->userWithRole('Editor'));

        $this->get(WebsitePageResource::getUrl('index'))->assertOk();

        foreach (WebsitePage::all() as $page) {
            $this->get(WebsitePageResource::getUrl('edit', ['record' => $page]))
                ->assertOk("Editor for {$page->slug} failed to render");
        }
    }

    public function test_an_editor_rewords_a_page_and_the_site_gets_it(): void
    {
        $this->actingAs($editor = $this->userWithRole('Editor'));
        $page = WebsitePage::where('slug', 'club')->first();

        Livewire::test(EditWebsitePage::class, ['record' => $page->getRouteKey()])
            ->fillForm(['content.mission' => 'To turn every street into a pitch.'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->getJson('/api/v1/pages/club')->assertJsonPath('mission', 'To turn every street into a pitch.');
        $this->assertSame($editor->id, $page->fresh()->updated_by);
        $this->assertCount(7, $page->fresh()->content['values'], 'Other blocks are untouched');
    }

    public function test_join_options_keep_the_keys_the_enquiry_forms_depend_on(): void
    {
        $this->actingAs($this->userWithRole('Editor'));
        $page = WebsitePage::where('slug', 'join')->first();
        $original = $page->content['joinOptions'];
        $undo = Repeater::fake();

        $edited = $original;
        $edited[0]['title'] = 'Come and play';
        $edited[0]['enquiryType'] = 'tampered';

        Livewire::test(EditWebsitePage::class, ['record' => $page->getRouteKey()])
            ->fillForm(['content.joinOptions' => $edited])
            ->call('save')
            ->assertHasNoFormErrors();
        $undo();

        $saved = $page->fresh()->content['joinOptions'];
        $this->assertSame('Come and play', $saved[0]['title']);
        $this->assertSame($original[0]['enquiryType'], $saved[0]['enquiryType']);
        $this->assertSame($original[0]['id'], $saved[0]['id']);
        $this->assertCount(count($original), $saved);
    }

    public function test_a_viewer_can_read_pages_but_not_edit_them(): void
    {
        $this->actingAs($this->userWithRole('Viewer'));
        $page = WebsitePage::first();

        $this->get(WebsitePageResource::getUrl('index'))->assertOk();
        $this->get(WebsitePageResource::getUrl('edit', ['record' => $page]))->assertForbidden();
    }
}
