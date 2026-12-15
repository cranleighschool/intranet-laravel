<?php

namespace Database\Factories;

use App\Enums\School;
use App\Models\SubPage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<SubPage>
 */
class SubPageFactory extends Factory
{
    public function definition(): array
    {
        $title = Str::title(fake()->unique()->words(2, true));

        return [
            'title' => $title,
            'slug' => Str::slug($title),
            'school' => School::Senior,
            'is_active' => true,
        ];
    }

    public function forSchool(?School $school): static
    {
        return $this->state(['school' => $school]);
    }

    public function hidden(): static
    {
        return $this->state(['is_active' => false]);
    }
}
