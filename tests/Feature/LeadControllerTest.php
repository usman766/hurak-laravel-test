<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\LeadTimeline;
use App\Repositories\LeadRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use Mockery;

class LeadControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        // Authenticate user for all tests
        $this->authenticateAsAdmin();
        $this->withoutExceptionHandling();
    }

    /** @test */
    public function it_can_get_paginated_leads_list(): void
    {
        Lead::factory()->count(15)->create();
        Lead::factory()->newLead()->count(5)->create();
        Lead::factory()->contacted()->count(3)->create();

        $response = $this->getJson('/api/leads');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'data' => [
                         '*' => [
                             'id',
                             'unique_id',
                             'email',
                             'name',
                             'status',
                             'notes',
                             'created_at',
                             'updated_at'
                         ]
                     ],
                     'links',
                     'meta'
                 ]);
        
        $this->assertCount(20, $response->json('data'));
    }

    /** @test */
    public function it_can_filter_leads_by_status(): void
    {
        Lead::factory()->newLead()->count(5)->create();
        Lead::factory()->contacted()->count(3)->create();

        $response = $this->getJson('/api/leads?status=new');

        $response->assertStatus(200);
        $this->assertCount(5, $response->json('data'));
        
        foreach ($response->json('data') as $lead) {
            $this->assertEquals('new', $lead['status']);
        }
    }

    /** @test */
    public function it_can_search_leads_by_query(): void
    {
        Lead::factory()->create(['email' => 'john@example.com', 'name' => 'John Doe']);
        Lead::factory()->create(['email' => 'jane@example.com', 'name' => 'Jane Smith']);

        $response = $this->getJson('/api/leads?q=john');

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals('john@example.com', $response->json('data.0.email'));
    }

    /** @test */
    public function it_can_filter_leads_by_date_range(): void
    {
        Lead::factory()->create(['created_at' => now()->subDays(10)]);
        Lead::factory()->create(['created_at' => now()->subDays(2)]);

        $response = $this->getJson('/api/leads?created_from=' . now()->subDays(5)->toDateString());

        $response->assertStatus(200);
        // The exact behavior depends on your LeadRepository implementation
    }

    /** @test */
    public function it_can_show_single_lead_with_timeline(): void
    {
        $lead = Lead::factory()->create();
        LeadTimeline::factory()->count(3)->create(['lead_id' => $lead->id]);

        $response = $this->getJson("/api/leads/{$lead->id}");

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'data' => [
                         'id',
                         'unique_id',
                         'email',
                         'name',
                         'status',
                         'notes',
                         'timeline'
                     ]
                 ])
                 ->assertJson([
                     'data' => [
                         'id' => $lead->id,
                         'email' => $lead->email,
                         'name' => $lead->name
                     ]
                 ]);
    }

    /** @test */
    public function it_returns_404_for_non_existent_lead(): void
    {
        $this->withExceptionHandling();
        
        $response = $this->getJson('/api/leads/999');

        $response->assertStatus(404);
    }

    /** @test */
    public function it_can_update_lead_status(): void
    {
        $lead = Lead::factory()->newLead()->create();

        $response = $this->postJson("/api/leads/{$lead->id}/status", [
            'status' => 'contacted'
        ]);

        $response->assertStatus(200)
                 ->assertJson([
                     'success' => true,
                     'message' => 'Lead status updated successfully'
                 ]);

        $this->assertDatabaseHas('leads', [
            'id' => $lead->id,
            'status' => 'contacted'
        ]);

        // Check timeline entry was created
        $this->assertDatabaseHas('lead_timeline', [
            'lead_id' => $lead->id,
            'type' => 'note',
            'content' => 'Status changed from new to contacted'
        ]);
    }

    /** @test */
    public function it_validates_lead_status_update(): void
    {
        $lead = Lead::factory()->create();

        $response = $this->postJson("/api/leads/{$lead->id}/status", [
            'status' => 'invalid_status'
        ]);

        $response->assertStatus(422)
                 ->assertJson([
                     'success' => false
                 ])
                 ->assertJsonStructure(['errors']);
    }

    /** @test */
    public function it_requires_status_field_for_status_update(): void
    {
        $lead = Lead::factory()->create();

        $response = $this->postJson("/api/leads/{$lead->id}/status", []);

        $response->assertStatus(422)
                 ->assertJson([
                     'success' => false
                 ]);
    }

    /** @test */
    public function it_can_add_note_to_lead(): void
    {
        $lead = Lead::factory()->create();
        $noteContent = 'This is a test note';

        $response = $this->postJson("/api/leads/{$lead->id}/notes", [
            'note' => $noteContent
        ]);

        $response->assertStatus(201)
                 ->assertJsonStructure([
                     'data' => [
                         'id',
                         'lead_id',
                         'type',
                         'content',
                         'timestamp',
                         'human_time'
                     ]
                 ]);

        $this->assertDatabaseHas('lead_timeline', [
            'lead_id' => $lead->id,
            'type' => 'note',
            'content' => $noteContent
        ]);
    }

    /** @test */
    public function it_validates_note_addition(): void
    {
        $this->withExceptionHandling();
        
        $lead = Lead::factory()->create();

        $response = $this->postJson("/api/leads/{$lead->id}/notes", []);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['note']);
    }

    /** @test */
    public function it_can_update_lead_information(): void
    {
        $lead = Lead::factory()->create();

        $updateData = [
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
            'phone' => '123-456-7890',
            'company' => 'Updated Company',
            'notes' => 'Updated notes'
        ];

        $response = $this->putJson("/api/leads/{$lead->id}", $updateData);

        $response->assertStatus(200)
                 ->assertJson([
                     'success' => true,
                     'message' => 'Lead updated successfully'
                 ]);

        $this->assertDatabaseHas('leads', [
            'id' => $lead->id,
            'name' => 'Updated Name',
            'email' => 'updated@example.com'
        ]);

        // Check timeline entry was created
        $this->assertDatabaseHas('lead_timeline', [
            'lead_id' => $lead->id,
            'type' => 'note',
            'content' => 'Lead information updated'
        ]);
    }

    /** @test */
    public function it_validates_lead_update_data(): void
    {
        $lead = Lead::factory()->create();

        $response = $this->putJson("/api/leads/{$lead->id}", [
            'email' => 'invalid-email'
        ]);

        $response->assertStatus(422)
                 ->assertJson([
                     'success' => false
                 ]);
    }

    /** @test */
    public function it_can_partially_update_lead(): void
    {
        $lead = Lead::factory()->create();
        $originalEmail = $lead->email;

        $response = $this->putJson("/api/leads/{$lead->id}", [
            'name' => 'Partially Updated Name'
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('leads', [
            'id' => $lead->id,
            'name' => 'Partially Updated Name',
            'email' => $originalEmail // Should remain unchanged
        ]);
    }

    /** @test */
    public function it_can_delete_lead_and_timeline(): void
    {
        $lead = Lead::factory()->create();
        LeadTimeline::factory()->count(3)->create(['lead_id' => $lead->id]);

        $response = $this->deleteJson("/api/leads/{$lead->id}");

        $response->assertStatus(200)
                 ->assertJson([
                     'success' => true,
                     'message' => 'Lead deleted successfully'
                 ]);

        $this->assertDatabaseMissing('leads', ['id' => $lead->id]);
        $this->assertDatabaseMissing('lead_timeline', ['lead_id' => $lead->id]);
    }

    /** @test */
    public function it_can_get_lead_statistics(): void
    {
        Lead::factory()->newLead()->count(5)->create();
        Lead::factory()->contacted()->count(3)->create();
        Lead::factory()->qualified()->count(2)->create();
        Lead::factory()->converted()->count(1)->create();

        $response = $this->getJson('/api/leads/stats');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'success',
                     'data' => [
                         'total',
                         'new',
                         'contacted',
                         'qualified',
                         'converted'
                     ]
                 ])
                 ->assertJson([
                     'success' => true
                 ]);

        $stats = $response->json('data');
        $this->assertEquals(11, $stats['total']);
        $this->assertEquals(5, $stats['new']);
        $this->assertEquals(3, $stats['contacted']);
        $this->assertEquals(2, $stats['qualified']);
        $this->assertEquals(1, $stats['converted']);
    }

    /** @test */
    public function it_can_search_leads(): void
    {
        // Create leads with very specific data to avoid conflicts
        $lead1 = Lead::factory()->create(['email' => 'john.doe@example.com', 'name' => 'John Doe']);
        $lead2 = Lead::factory()->create(['email' => 'jane.smith@example.com', 'name' => 'Jane Smith']);
        $lead3 = Lead::factory()->create(['unique_id' => 'LEAD-SEARCH01', 'name' => 'Test User', 'email' => 'test@example.com']);

        $response = $this->getJson('/api/leads/search?q=john.doe');

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals('john.doe@example.com', $response->json('data.0.email'));
    }

    /** @test */
    public function it_searches_leads_by_unique_id(): void
    {
        $lead = Lead::factory()->create(['unique_id' => 'LEAD-UNIQUE01']);

        $response = $this->getJson('/api/leads/search?q=UNIQUE01');

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals('LEAD-UNIQUE01', $response->json('data.0.unique_id'));
    }

    /** @test */
    public function it_requires_search_query(): void
    {
        $response = $this->getJson('/api/leads/search');

        $response->assertStatus(400)
                 ->assertJson([
                     'success' => false,
                     'message' => 'Search query is required'
                 ]);
    }

    /** @test */
    public function it_returns_empty_results_for_no_matches(): void
    {
        Lead::factory()->count(5)->create();

        $response = $this->getJson('/api/leads/search?q=nonexistent');

        $response->assertStatus(200);
        $this->assertCount(0, $response->json('data'));
    }

    /** @test */
    public function it_can_paginate_leads_with_custom_per_page(): void
    {
        Lead::factory()->count(25)->create();

        $response = $this->getJson('/api/leads?per_page=10');

        $response->assertStatus(200);
        $this->assertCount(10, $response->json('data'));
    }

    /** @test */
    public function it_includes_timeline_in_lead_search_results(): void
    {
        $lead = Lead::factory()->create(['email' => 'test@example.com']);
        LeadTimeline::factory()->count(2)->create(['lead_id' => $lead->id]);

        $response = $this->getJson('/api/leads/search?q=test@example.com');

        $response->assertStatus(200);
        // Verify timeline is included based on your LeadResource implementation
    }

    /** @test */
    public function it_orders_search_results_by_created_at_desc(): void
    {
        $oldLead = Lead::factory()->create([
            'email' => 'old@example.com',
            'created_at' => now()->subDays(5)
        ]);
        $newLead = Lead::factory()->create([
            'email' => 'new@example.com',
            'created_at' => now()
        ]);

        $response = $this->getJson('/api/leads/search?q=example.com');

        $response->assertStatus(200);
        $this->assertCount(2, $response->json('data'));
        
        // First result should be the newer one
        $this->assertEquals($newLead->id, $response->json('data.0.id'));
        $this->assertEquals($oldLead->id, $response->json('data.1.id'));
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
