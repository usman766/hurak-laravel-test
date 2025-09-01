<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Email;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Email>
 */
class EmailFactory extends Factory
{
    protected $model = Email::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'message_id' => '<' . $this->faker->uuid() . '@' . $this->faker->domainName() . '>',
            'from_email' => $this->faker->safeEmail(),
            'from_name' => $this->faker->name(),
            'subject' => $this->faker->sentence(),
            'body' => $this->faker->paragraphs(3, true),
            'received_at' => $this->faker->dateTimeBetween('-30 days', 'now'),
            'status' => $this->faker->randomElement(['pending', 'processed', 'forwarded', 'ignored']),
            'type' => $this->faker->randomElement(['issue', 'sales', 'mixed', 'internal']),
            'keywords_found' => $this->faker->randomElements(['support', 'help', 'pricing', 'demo', 'urgent'], $this->faker->numberBetween(0, 3)),
            'forwarded_to' => $this->faker->optional()->safeEmail(),
            'zoho_ticket_id' => $this->faker->optional()->numerify('######'),
        ];
    }

    /**
     * Indicate that the email is pending.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'pending',
        ]);
    }

    /**
     * Indicate that the email is processed.
     */
    public function processed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'processed',
        ]);
    }

    /**
     * Indicate that the email is forwarded.
     */
    public function forwarded(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'forwarded',
            'forwarded_to' => $this->faker->safeEmail(),
        ]);
    }
}
