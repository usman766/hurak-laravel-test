<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\LeadTimeline;
use App\Models\Lead;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\LeadTimeline>
 */
class LeadTimelineFactory extends Factory
{
    protected $model = LeadTimeline::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lead_id' => Lead::factory(),
            'type' => $this->faker->randomElement(['email_received', 'email_sent', 'note']),
            'content' => $this->faker->sentence(),
            'timestamp' => $this->faker->dateTimeBetween('-30 days', 'now'),
        ];
    }

    /**
     * Indicate that the timeline entry is a note.
     */
    public function note(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'note',
            'content' => $this->faker->paragraph(),
        ]);
    }

    /**
     * Indicate that the timeline entry is a status change.
     */
    public function statusChange(string $oldStatus = 'new', string $newStatus = 'contacted'): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'note',
            'content' => "Status changed from {$oldStatus} to {$newStatus}",
        ]);
    }
}
