<?php

namespace Database\Factories;

use App\Models\TenantApplication;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TenantApplication>
 */
class TenantApplicationFactory extends Factory
{
    protected $model = TenantApplication::class;

    public function definition(): array
    {
        return [
            'uuid' => $this->faker->uuid(),
            'access_token' => bin2hex(random_bytes(20)),
            'name' => $this->faker->name(),
            'phone' => '+91'.$this->faker->numerify('##########'),
            'email' => $this->faker->unique()->safeEmail(),
            'status' => 'pending',
            'currency' => 'INR',
        ];
    }
}
