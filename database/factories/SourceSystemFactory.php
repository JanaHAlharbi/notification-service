<?php

namespace Database\Factories;

use App\Models\SourceSystem;
use Illuminate\Database\Eloquent\Factories\Factory;

class SourceSystemFactory extends Factory
{
    protected $model = SourceSystem::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->company().' System',
            'slug' => $this->faker->unique()->slug(2),
            'api_key_hash' => SourceSystem::hashKey($this->faker->uuid()),
            'active' => true,
        ];
    }
}
