<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ContributionType;
use App\Models\Contribution;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Contribution>
 */
final class ContributionFactory extends Factory
{
    protected $model = Contribution::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $number = $this->faker->numberBetween(1, 999);

        return [
            'repo' => 'he4rt/'.$this->faker->slug(2),
            'actor_login' => $this->faker->userName(),
            'actor_id' => $this->faker->numberBetween(1, 99999),
            'type' => ContributionType::Pr,
            'external_ref' => ContributionType::Pr->ref($number),
            'target_ref' => null,
            'occurred_at' => $this->faker->dateTimeThisYear(),
            'metadata' => ['title' => $this->faker->sentence()],
        ];
    }
}
