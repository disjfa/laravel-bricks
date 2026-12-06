<?php

namespace Database\Factories;

use App\Models\MediaWorkflow;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<MediaWorkflow>
 */
class MediaWorkflowFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => Str::ucfirst(fake()->words(2, true)),
            'steps' => [],
        ];
    }

    /**
     * Crops to a wide header of 1980 by 800.
     */
    public function header(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'Header',
            'steps' => [
                ['type' => 'crop', 'settings' => ['width' => 1980, 'height' => 800]],
            ],
        ]);
    }
}
