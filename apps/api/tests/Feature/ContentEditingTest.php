<?php

namespace Tests\Feature;

use App\Filament\Pages\SiteSettings;
use App\Filament\Resources\Articles\Pages\CreateArticle;
use App\Filament\Resources\Players\Pages\EditPlayer;
use App\Filament\Resources\Videos\Schemas\VideoForm;
use App\Models\Article;
use App\Models\Player;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Team;
use App\Support\LegacyContent;
use App\Support\RichText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The regression the hand-built forms exist to prevent: saving a record in the
 * panel must never change the shape the website reads (PROGRESS.md blocker 1).
 */
class ContentEditingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        Storage::fake('public');
        $this->actingAs($this->userWithRole('Editor', [
            'name' => 'Editor', 'email' => 'editor@example.test',
            'password' => 'a-long-test-password', 'is_active' => true,
        ]));
    }

    private function player(): Player
    {
        $team = Team::create(['slug' => 'senior', 'name' => 'Senior Team', 'short_name' => 'Senior', 'age_group' => 'Senior', 'status' => 'active', 'summary' => 'x']);

        return Player::create([
            'slug' => 'imran-yasin', 'name' => 'Imran Yasin', 'position' => 'Midfielder',
            'team_id' => $team->id, 'nationality' => 'Ugandan', 'age_group' => 'Senior',
            'status' => 'active', 'is_published' => true,
            'bio_html' => '<p>Before.</p>',
            'journey' => [['label' => '2024', 'detail' => 'Joined']],
            'achievements' => ['Captain'],
        ]);
    }

    public function test_saving_a_player_keeps_every_list_a_list(): void
    {
        $player = $this->player();

        Livewire::test(EditPlayer::class, ['record' => $player->getRouteKey()])
            ->fillForm([
                'bio_html' => '<p>A single paragraph typed into the editor.</p>',
                'achievements' => [['achievement' => 'Captain'], ['achievement' => 'Top scorer']],
                'journey' => [['label' => '2025', 'detail' => 'First senior start']],
                'stats' => ['goals' => '7', 'appearances' => '12'],
                'quote' => ['text' => 'We play for the street.', 'attribution' => 'Imran'],
                'photo' => UploadedFile::fake()->image('portrait.jpg', 800, 1000),
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $player->refresh();
        $this->assertIsArray($player->achievements);
        $this->assertIsArray($player->journey);
        $this->assertStringStartsWith('players/', $player->photo);
        Storage::disk('public')->assertExists($player->photo);

        $this->getJson('/api/v1/players/imran-yasin')
            ->assertOk()
            ->assertJsonPath('achievements', ['Captain', 'Top scorer'])
            ->assertJsonPath('journey.0.label', '2025')
            ->assertJsonPath('stats.goals', 7)
            ->assertJsonPath('quote.text', 'We play for the street.')
            ->assertJsonPath('bioHtml', fn ($html) => str_contains($html, 'A single paragraph'));
    }

    public function test_an_article_written_in_the_editor_reaches_the_api_sanitised(): void
    {
        Livewire::test(CreateArticle::class)
            ->fillForm([
                'title' => 'Season opener',
                'slug' => 'season-opener',
                'excerpt' => 'We start on Saturday.',
                'body_html' => '<h2>Preview</h2><p>Kick-off is at <strong>four</strong>.</p><img src=x onerror=alert(1)>',
                'category' => 'Club News',
                'author' => 'Editor',
                'published_at' => '2026-11-28',
                'tags' => ['senior', 'fixtures'],
                'featured_image' => UploadedFile::fake()->image('cover.jpg', 1600, 900),
                'featured_image_alt' => 'The squad warming up',
                'is_published' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertIsArray(Article::first()->tags);

        $this->getJson('/api/v1/articles/season-opener')
            ->assertOk()
            ->assertJsonPath('tags', ['senior', 'fixtures'])
            ->assertJsonPath('bodyHtml', fn ($html) => str_contains($html, '<strong>four</strong>')
                && ! str_contains($html, 'onerror'));
    }

    public function test_site_settings_save_and_are_served(): void
    {
        Setting::put('contact', ['general' => 'old@example.test', 'phone' => '+256 700 000 001', 'address' => 'Kampala'], 'contact');

        Livewire::test(SiteSettings::class)
            ->fillForm([
                'contact.general' => 'hello@example.test',
                'socials' => [['label' => 'Instagram', 'handle' => '@club', 'href' => 'https://instagram.com/club']],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->getJson('/api/v1/settings')
            ->assertJsonPath('contact.general', 'hello@example.test')
            ->assertJsonPath('socials.0.handle', '@club');
    }

    public function test_a_viewer_sees_settings_read_only_and_cannot_save(): void
    {
        $this->actingAs($this->userWithRole('Viewer'));

        $this->get(SiteSettings::getUrl())->assertOk();
        Livewire::test(SiteSettings::class)->call('save')->assertForbidden();
    }

    public function test_a_media_user_cannot_open_site_settings(): void
    {
        Role::findByName('Media')->revokePermissionTo('settings.view');
        $this->actingAs($this->userWithRole('Media'));

        $this->get(SiteSettings::getUrl())->assertForbidden();
    }

    public function test_legacy_paragraphs_become_html_and_seed_images_move_to_the_backend(): void
    {
        $this->assertSame('<h2>Heading</h2><p>Body &amp; more</p>', RichText::fromParagraphs(['## Heading', 'Body & more']));

        $player = $this->player();
        DB::table('players')->where('id', $player->id)->update(['photo' => '/images/player-celebration.jpg']);

        LegacyContent::importSeedMedia();

        $this->assertSame('seed/player-celebration.jpg', $player->fresh()->photo);
        Storage::disk('public')->assertExists('seed/player-celebration.jpg');
    }

    public function test_youtube_links_are_reduced_to_the_video_id(): void
    {
        $this->assertSame('dQw4w9WgXcQ', VideoForm::youtubeId('https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=3'));
        $this->assertSame('dQw4w9WgXcQ', VideoForm::youtubeId('https://youtu.be/dQw4w9WgXcQ'));
        $this->assertNull(VideoForm::youtubeId('not a link'));
    }
}
