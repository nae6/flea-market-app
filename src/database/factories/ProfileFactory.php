<?php

namespace Database\Factories;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Profile>
 */
class ProfileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'user_name' => fake()->name(),
            'avatar_url' => fake()->imageUrl(),
            'zip_code' => fake()->numerify('###-####'),
            'address' => fake()->address(),
            'building' => fake()->optional()->secondaryAddress(),
        ];
    }
}
