<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Article;
use App\Models\Fixture;
use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HomeAndActivityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
    }

    private function team(): Team
    {
        return Team::create(['slug' => 'senior', 'name' => 'Senior Team', 'short_name' => 'Senior', 'age_group' => 'Senior', 'status' => 'active', 'summary' => 'x']);
    }

    public function test_changes_by_a_signed_in_person_are_recorded_and_seeding_is_not(): void
    {
        $team = $this->team();
        $this->assertSame(0, Activity::count(), 'Nobody signed in: nothing logged');

        $this->actingAs($editor = $this->userWithRole('Editor', ['name' => 'Sarah Nakato']));
        $team->update(['summary' => 'Our first team', 'updated_at' => now()]);

        $entry = Activity::sole();
        $this->assertSame($editor->id, $entry->user_id);
        $this->assertSame(['summary'], $entry->fields);
        $this->assertSame('Sarah Nakato edited the team Senior Team', $entry->sentence());
    }

    public function test_passwords_are_never_written_to_the_log(): void
    {
        $this->actingAs($admin = $this->userWithRole('Administrator'));
        $admin->update(['password' => 'another-long-password']);

        $this->assertSame(0, Activity::where('subject_type', 'User')->count());
    }

    public function test_home_lists_what_needs_doing_for_this_person(): void
    {
        $team = $this->team();
        Fixture::create([
            'slug' => 'vs-kansanga', 'team_id' => $team->id, 'opponent' => 'Kansanga Stars', 'home' => true,
            'kickoff' => now()->subDay(), 'venue' => 'Namuwongo', 'competition' => 'League', 'status' => 'scheduled', 'is_published' => true,
        ]);
        Article::create([
            'slug' => 'draft', 'title' => 'Training returns', 'category' => 'Club News', 'author' => 'Media',
            'published_at' => now(), 'excerpt' => 'x', 'featured_image' => 'x.jpg', 'featured_image_alt' => 'x', 'is_published' => false,
        ]);

        $this->actingAs($this->userWithRole('Editor'));
        $this->get('/admin')
            ->assertOk()
            ->assertSee('Add the result for Senior vs Kansanga Stars')
            ->assertSee('Review &quot;Training returns&quot;', false)
            ->assertSee('Enter a result')
            ->assertSee('class="tfc-tabbar"', false);
    }

    public function test_a_viewer_sees_no_action_button_and_no_hidden_sections(): void
    {
        $this->actingAs($this->userWithRole('Viewer'));

        $this->get('/admin')->assertOk()->assertDontSee('Enter a result')->assertDontSee('Add a fixture');
    }

    public function test_the_sign_in_screen_carries_the_club_panel(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee('tfc-auth-brand', false);
    }
}
