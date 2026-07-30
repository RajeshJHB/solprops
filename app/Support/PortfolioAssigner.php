<?php

namespace App\Support;

use App\Models\PropertyManager;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PortfolioAssigner
{
    public function assign(User $user, PropertyManager $portfolio): void
    {
        DB::transaction(function () use ($user, $portfolio): void {
            $previousId = $user->active_property_manager_id;

            if ((int) $previousId === (int) $portfolio->id) {
                return;
            }

            $user->forceFill([
                'active_property_manager_id' => $portfolio->id,
            ])->save();

            if ($previousId === null) {
                return;
            }

            $previous = PropertyManager::query()->find($previousId);

            if (! $previous) {
                return;
            }

            if ((int) $previous->user_id === (int) $user->id) {
                $previous->forceFill(['user_id' => null])->save();
            }
        });
    }
}
