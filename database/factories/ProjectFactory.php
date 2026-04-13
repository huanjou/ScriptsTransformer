<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Project;
use App\Enums\ProjectStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Project>
 */
class ProjectFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Project::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $createdAt = $this->faker->dateTimeBetween('-1 year', 'now');
        
        return [
            'user_id' => User::factory(),
            'original_archive_name' => $this->faker->word() . '.zip',
            'storage_path' => 'archives/' . $this->faker->uuid() . '.zip',
            'processed_storage_path' => null,
            'status' => $this->faker->randomElement(ProjectStatus::cases()),
            'created_at' => $createdAt,
            'updated_at' => $this->faker->dateTimeBetween($createdAt, 'now'),
        ];
    }
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ProjectStatus::Completed,
            'processed_storage_path' => 'downloads/' . $this->faker->uuid() . '.zip',
        ]);
    }
}
