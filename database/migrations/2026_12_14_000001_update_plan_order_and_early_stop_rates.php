<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Match the menu flyer: show plans as 1 → 2 → 3 meals and use the flyer's
 * early-stop per-day rates (1 meal AED 9, 2 meals AED 15, 3 meals AED 19).
 * Existing subscriptions keep the rate stored on them (early_stop_rate).
 */
return new class extends Migration
{
    private array $new = [1 => ['sort' => 1, 'early_stop' => 9], 2 => ['sort' => 2, 'early_stop' => 15], 3 => ['sort' => 3, 'early_stop' => 19]];
    private array $old = [1 => ['sort' => 1, 'early_stop' => 8], 2 => ['sort' => 3, 'early_stop' => 13], 3 => ['sort' => 2, 'early_stop' => 17]];

    public function up(): void
    {
        $this->apply($this->new);
    }

    public function down(): void
    {
        $this->apply($this->old);
    }

    private function apply(array $values): void
    {
        if (! Schema::hasTable('plans')) {
            return;
        }
        foreach ($values as $meals => $v) {
            DB::table('plans')->where('meals', $meals)->update($v + ['updated_at' => now()]);
        }
    }
};
