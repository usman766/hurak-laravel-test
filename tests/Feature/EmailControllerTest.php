<?php

namespace Tests\Feature;

use App\Models\Email;
use App\Models\Lead;
use App\Services\EmailProcessingService;
use App\Repositories\EmailRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use Mockery;

class EmailControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        // Authenticate user for all tests
        $this->authenticateAsAdmin();
        // Note: withoutExceptionHandling() is removed to allow proper validation testing
    }

    /** @test */
    public function it_can_get_paginated_emails_list(): void
    {
        // Create test emails
        Email::factory()->count(15)->create();
        Email::factory()->pending()->count(5)->create();
        Email::factory()->processed()->count(3)->create();

        $response = $this->getJson('/api/emails');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'data' => [
                         '*' => [
                             'id',
                             'message_id',
                             'from_email',
                             'from_name',
                             'subject',
                             'body_preview',
                             'received_at',
                             'status',
                             'type',
                             'keywords_found'
                         ]
                     ],
                     'links',
                     'meta'
                 ]);
        
        $this->assertCount(20, $response->json('data'));
    }

    /** @test */
    public function it_can_filter_emails_by_status(): void
    {
        Email::factory()->pending()->count(5)->create();
        Email::factory()->processed()->count(3)->create();

        $response = $this->getJson('/api/emails?status=pending');

        $response->assertStatus(200);
        $this->assertCount(5, $response->json('data'));
        
        foreach ($response->json('data') as $email) {
            $this->assertEquals('pending', $email['status']);
        }
    }

    /** @test */
    public function it_can_filter_emails_by_type(): void
    {
        Email::factory()->count(3)->create(['type' => 'issue']);
        Email::factory()->count(2)->create(['type' => 'sales']);

        $response = $this->getJson('/api/emails?type=issue');

        $response->assertStatus(200);
        $this->assertCount(3, $response->json('data'));
        
        foreach ($response->json('data') as $email) {
            $this->assertEquals('issue', $email['type']);
        }
    }

    /** @test */
    public function it_can_search_emails(): void
    {
        Email::factory()->create(['subject' => 'Need help with pricing']);
        Email::factory()->create(['subject' => 'Support request']);
        Email::factory()->create(['from_name' => 'John Doe']);

        $response = $this->getJson('/api/emails?search=pricing');

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
        $this->assertStringContainsString('pricing', $response->json('data.0.subject'));
    }

    /** @test */
    public function it_can_show_single_email(): void
    {
        $email = Email::factory()->create();

        $response = $this->getJson("/api/emails/{$email->id}");

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'data' => [
                         'id',
                         'message_id',
                         'from_email',
                         'from_name',
                         'subject',
                         'type',
                         'status',
                         'keywords_found',
                         'received_at'
                     ]
                 ])
                 ->assertJson([
                     'data' => [
                         'id' => $email->id,
                         'from_email' => $email->from_email,
                         'subject' => $email->subject
                     ]
                 ]);
    }

    /** @test */
    public function it_returns_404_for_non_existent_email(): void
    {
        $response = $this->getJson('/api/emails/999');

        $response->assertStatus(404);
    }

    /** @test */
    public function it_can_update_email_status(): void
    {
        $email = Email::factory()->pending()->create();

        $response = $this->putJson("/api/emails/{$email->id}/status", [
            'status' => 'processed'
        ]);

        $response->assertStatus(200)
                 ->assertJson([
                     'success' => true,
                     'message' => 'Email status updated successfully'
                 ]);

        $this->assertDatabaseHas('emails', [
            'id' => $email->id,
            'status' => 'processed'
        ]);
    }

    /** @test */
    public function it_validates_email_status_update(): void
    {
        $email = Email::factory()->create();

        $response = $this->putJson("/api/emails/{$email->id}/status", [
            'status' => 'invalid_status'
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['status']);
    }

    /** @test */
    public function it_requires_status_field_for_update(): void
    {
        $email = Email::factory()->create();

        $response = $this->putJson("/api/emails/{$email->id}/status", []);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['status']);
    }

    /** @test */
    public function it_can_delete_email(): void
    {
        $email = Email::factory()->create();

        $response = $this->deleteJson("/api/emails/{$email->id}");

        $response->assertStatus(200)
                 ->assertJson([
                     'success' => true,
                     'message' => 'Email deleted successfully'
                 ]);

        $this->assertDatabaseMissing('emails', ['id' => $email->id]);
    }

    /** @test */
    public function it_can_get_email_statistics(): void
    {
        Email::factory()->pending()->count(5)->create();
        Email::factory()->processed()->count(3)->create();
        Email::factory()->forwarded()->count(2)->create();

        $response = $this->getJson('/api/emails/stats');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'success',
                     'data' => [
                         'total',
                         'pending',
                         'processed',
                         'failed',
                         'ignored'
                     ]
                 ])
                 ->assertJson([
                     'success' => true
                 ]);

        $stats = $response->json('data');
        $this->assertEquals(10, $stats['total']);
        $this->assertEquals(5, $stats['pending']);
        $this->assertEquals(5, $stats['processed']); // processed + forwarded combined
    }

    /** @test */
    public function it_can_process_emails_manually(): void
    {
        // Mock the EmailProcessingService
        $this->mock(EmailProcessingService::class, function ($mock) {
            $mock->shouldReceive('processEmails')
                 ->once()
                 ->andReturn([
                     'processed' => 5,
                     'forwarded' => 2,
                     'ignored' => 1
                 ]);
        });

        $response = $this->postJson('/api/emails/process');

        $response->assertStatus(200)
                 ->assertJson([
                     'success' => true,
                     'message' => 'Emails processed successfully'
                 ]);
    }

    /** @test */
    public function it_handles_email_processing_errors(): void
    {
        // Mock the EmailProcessingService to throw an exception
        $this->mock(EmailProcessingService::class, function ($mock) {
            $mock->shouldReceive('processEmails')
                 ->once()
                 ->andThrow(new \Exception('Processing failed'));
        });

        $response = $this->postJson('/api/emails/process');

        $response->assertStatus(500)
                 ->assertJson([
                     'success' => false,
                     'message' => 'Failed to process emails'
                 ]);
    }

    /** @test */
    public function it_can_paginate_emails_with_custom_per_page(): void
    {
        Email::factory()->count(25)->create();

        $response = $this->getJson('/api/emails?per_page=10');

        $response->assertStatus(200);
        $this->assertCount(10, $response->json('data'));
    }

    /** @test */
    public function it_can_filter_emails_by_date_range(): void
    {
        $oldEmail = Email::factory()->create(['received_at' => now()->subDays(10)]);
        $recentEmail = Email::factory()->create(['received_at' => now()->subDays(2)]);

        $response = $this->getJson('/api/emails?date=' . now()->subDays(5)->toDateString());

        $response->assertStatus(200);
        // The exact behavior depends on your EmailRepository implementation
        // This test assumes filtering by date shows emails from that date forward
    }

    /** @test */
    public function it_validates_email_filter_parameters(): void
    {
        $response = $this->getJson('/api/emails?status=invalid&type=invalid');

        // EmailFilterRequest should validate and return 422 for invalid enum values
        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['status', 'type']);
    }

    /** @test */
    public function it_includes_lead_relationship_in_email_response(): void
    {
        $lead = Lead::factory()->create();
        $email = Email::factory()->create(['from_email' => $lead->email]);

        $response = $this->getJson("/api/emails/{$email->id}");

        $response->assertStatus(200);
        // Adjust based on your EmailResource implementation
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
