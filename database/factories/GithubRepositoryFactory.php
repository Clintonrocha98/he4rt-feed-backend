<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\GithubRepository;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GithubRepository>
 */
final class GithubRepositoryFactory extends Factory
{
    protected $model = GithubRepository::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'full_name' => 'he4rt/'.$this->faker->unique()->slug(2),
            'last_backfilled_at' => null,
            'is_active' => true,
        ];
    }
}
