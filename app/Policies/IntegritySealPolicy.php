<?php

namespace App\Policies;

use App\Models\User;

class IntegritySealPolicy
{
    /**
     * Superadmins and admins can open the Integrity page, see the chain's
     * status and run a check. The page lists problems by case reference,
     * so it is kept to people who can already see every case.
     */
    public function viewAny(User $authUser): bool
    {
        return $authUser->isAdmin();
    }
}
