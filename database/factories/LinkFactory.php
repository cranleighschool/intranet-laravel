<?php

namespace Database\Factories;

use App\Contracts\TilePage;
use App\Models\Link;
use App\Models\SubPage;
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
    public function on(TilePage ...$pages): static
    {
        return $this->afterCreating(fn (Link $link) => $link->syncPages($pages));
    }

    /**
     * A tile that opens a sub-page rather than a web address.
     */
    public function opening(SubPage $subPage): static
    {
        return $this->state(['url' => null, 'opens_sub_page_id' => $subPage->id]);
    }
}
