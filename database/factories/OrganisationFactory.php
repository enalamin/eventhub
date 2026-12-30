<?php

namespace Database\Factories;

use App\Models\Organisation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Organisation>
 */
class OrganisationFactory extends Factory
{
    protected $model = Organisation::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'name' => $name,
            'industry' => fake()->randomElement([
                'Event Management',
                'Hospitality',
                'Technology',
                'Media & Entertainment',
                'Education',
                'Finance',
            ]),
            'website' => 'https://'.fake()->unique()->domainName(),
        ];
    }
}
