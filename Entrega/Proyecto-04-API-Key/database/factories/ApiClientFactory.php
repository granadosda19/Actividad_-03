<?php

namespace Database\Factories;

use App\Models\ApiClient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApiClient>
 */
class ApiClientFactory extends Factory
{
    protected $model = ApiClient::class;

    public function definition(): array
    {
        $plainKey = ApiClient::generatePlainKey();

        return [
            'name' => $this->faker->unique()->company(),
            'description' => $this->faker->sentence(6),
            'key_prefix' => ApiClient::extractPrefix($plainKey),
            'key_hash' => ApiClient::hashKey($plainKey),
            'active' => true,
            'last_used_at' => null,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'active' => false,
        ]);
    }
}
