<?php

namespace App\Support;

use App\Models\PropertyManager;
use App\Models\User;
use RuntimeException;

class CurrentPortfolio
{
    public function forUser(User $user): PropertyManager
    {
        $portfolio = $user->propertyManager;

        if (! $portfolio) {
            throw new RuntimeException('No property manager portfolio is linked to this account.');
        }

        return $portfolio;
    }
}
