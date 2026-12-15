<?php

namespace Database\Factories;

use App\Enums\Audience;
use App\Models\Link;
use App\Models\LinkClick;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LinkClick>
 */
class LinkClickFactory extends Factory
{
    public function definition(): array
    {
        return [
            'link_id' => Link::factory(),
            'audience' => fake()->randomElement(Audience::cases()),
            'user_id' => null,
            'clicked_at' => fake()->dateTimeBetween('-30 days'),
        ];
    }
}
