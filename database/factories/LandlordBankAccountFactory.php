<?php

namespace Database\Factories;

use App\Models\Bank;
use App\Models\Landlord;
use App\Models\LandlordBankAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LandlordBankAccount>
 */
class LandlordBankAccountFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'landlord_id' => Landlord::factory(),
            'bank_id' => null,
            'account_name' => fake()->name(),
            'account_number' => fake()->bankAccountNumber(),
            'account_type' => fake()->randomElement(['Cheque', 'Savings', 'Transmission']),
            'other_details' => fake()->optional()->sentence(),
        ];
    }

    public function forBank(Bank $bank): static
    {
        return $this->state(fn (array $attributes): array => [
            'bank_id' => $bank->id,
        ]);
    }
}
