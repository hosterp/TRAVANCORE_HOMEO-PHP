<?php

namespace Database\Factories;

use App\Models\CashCreditTimerLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CashCreditTimerLog>
 */
class CashCreditTimerLogFactory extends Factory
{
    protected $model = CashCreditTimerLog::class;

    public function definition(): array
    {
        $user = User::query()->first() ?? User::factory()->create();
        $started = now()->subSeconds(16);
        $ended = now();

        return [
            'invoice_ref' => 'INV/'.now()->format('Y').'/'.str_pad((string) fake()->unique()->numberBetween(1, 99999), 5, '0', STR_PAD_LEFT),
            'customer_name' => fake()->name(),
            'all_users_on_bill' => $user->name,
            'worked_by_user_id' => $user->id,
            'worked_by_name' => $user->name,
            'started_by_user_id' => $user->id,
            'started_by_name' => $user->name,
            'completed_by_user_id' => $user->id,
            'completed_by_name' => $user->name,
            'billing_stage' => 'Full Billing',
            'started_at' => $started,
            'ended_at' => $ended,
            'breaks_count' => 0,
            'total_break_seconds' => 0,
            'work_duration_seconds' => 16,
            'status' => 'done',
        ];
    }
}
