<?php

namespace Tests\Feature;

use App\Mail\EnquiryAcknowledged;
use App\Mail\EnquiryReceived;
use App\Models\Enquiry;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EnquiryTest extends TestCase
{
    use RefreshDatabase;

    private array $valid = [
        'type' => 'Partnership',
        'name' => 'Grace Achieng',
        'email' => 'grace@example.test',
        'phone' => '+256 700 000 123',
        'organisation' => 'Example Ltd',
        'message' => 'We would like to sponsor the Under-17 kit next season.',
        'consent' => true,
        'page' => '/partner-with-us',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
    }

    public function test_an_enquiry_is_stored_then_emailed_to_the_club_and_the_sender(): void
    {
        Mail::fake();

        $this->postJson('/api/v1/enquiries', $this->valid)
            ->assertCreated()
            ->assertJsonPath('replyTo', 'online@takeovercreatives.com');

        $enquiry = Enquiry::sole();
        $this->assertSame('online@takeovercreatives.com', $enquiry->routed_to);
        $this->assertNotNull($enquiry->consent_at);
        $this->assertNotNull($enquiry->notified_at);
        $this->assertNotNull($enquiry->acknowledged_at);

        Mail::assertSent(EnquiryReceived::class, fn ($m) => $m->hasTo('online@takeovercreatives.com') && $m->hasReplyTo('grace@example.test'));
        Mail::assertSent(EnquiryAcknowledged::class, fn ($m) => $m->hasTo('grace@example.test'));
    }

    public function test_every_type_goes_to_the_one_club_inbox_for_now(): void
    {
        foreach (Enquiry::TYPES as $type) {
            $this->assertSame('online@takeovercreatives.com', Enquiry::inboxFor($type), $type);
        }
        $this->assertSame('online@takeovercreatives.com', Setting::get('contact')['general'] ?? 'online@takeovercreatives.com');
    }

    public function test_a_failed_email_never_loses_the_enquiry(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('Resend is down'));

        $this->postJson('/api/v1/enquiries', $this->valid)->assertCreated();

        $enquiry = Enquiry::sole();
        $this->assertNull($enquiry->notified_at, 'Shown in the panel as not sent');
    }

    public function test_consent_and_a_real_message_are_required(): void
    {
        Mail::fake();

        $this->postJson('/api/v1/enquiries', [...$this->valid, 'consent' => false])->assertUnprocessable()->assertJsonValidationErrors('consent');
        $this->postJson('/api/v1/enquiries', [...$this->valid, 'type' => 'Hacking'])->assertJsonValidationErrors('type');
        $this->postJson('/api/v1/enquiries', [...$this->valid, 'email' => 'not-an-email'])->assertJsonValidationErrors('email');
        $this->assertSame(0, Enquiry::count());
    }

    public function test_bots_filling_the_hidden_field_are_quietly_ignored(): void
    {
        Mail::fake();

        $this->postJson('/api/v1/enquiries', [...$this->valid, 'website' => 'http://spam.example'])->assertCreated();

        $this->assertSame(0, Enquiry::count());
        Mail::assertNothingSent();
    }

    public function test_more_than_five_in_ten_minutes_are_refused(): void
    {
        Mail::fake();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/enquiries', $this->valid)->assertCreated();
        }
        $this->postJson('/api/v1/enquiries', $this->valid)->assertTooManyRequests();
    }

    public function test_a_viewer_can_read_enquiries_but_not_mark_them_handled(): void
    {
        Mail::fake();
        $this->postJson('/api/v1/enquiries', $this->valid);
        $enquiry = Enquiry::sole();

        $this->actingAs($this->userWithRole('Viewer'));
        $this->get('/admin/enquiries')->assertOk()->assertSee('Grace Achieng');
        $this->get("/admin/enquiries/{$enquiry->id}")->assertOk()->assertDontSee('Mark handled');
    }

    public function test_an_editor_can_mark_an_enquiry_handled(): void
    {
        Mail::fake();
        $this->postJson('/api/v1/enquiries', $this->valid);
        $enquiry = Enquiry::sole();

        $this->actingAs($this->userWithRole('Editor'));
        $this->get("/admin/enquiries/{$enquiry->id}")->assertOk()->assertSee('Mark handled');
    }
}
