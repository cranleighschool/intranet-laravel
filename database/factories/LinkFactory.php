<?php

namespace Database\Factories;

use App\Enums\Audience;
use App\Models\Link;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Link>
 */
class LinkFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->unique()->words(2, true),
            'url' => fake()->url(),
            'icon' => null,
            'background_colour' => Link::DEFAULT_BACKGROUND,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    /**
     * Tag the link onto pages (appended to the end of each).
     */
    public function on(Audience ...$audiences): static
    {
        return $this->afterCreating(fn (Link $link) => $link->syncAudiences($audiences));
    }
}
