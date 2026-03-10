<?php

namespace Database\Factories;

use App\Enums\SmsStatus;
use App\Models\Project;
use App\Models\SmsMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\SmsMessage>
 */
class SmsMessageFactory extends Factory
{
    protected $model = SmsMessage::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'phone' => '+998'.(string) $this->faker->numberBetween(900000000, 999999999),
            'message' => $this->faker->sentence(6),
            'status' => SmsStatus::Pending,
            'provider' => 'fake',
            'provider_message_id' => null,
            'provider_response' => null,
            'error_message' => null,
            'sent_at' => null,
        ];
    }
}
