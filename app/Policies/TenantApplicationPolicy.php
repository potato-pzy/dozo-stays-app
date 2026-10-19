<?php

namespace App\Policies;

use App\Models\TenantApplication;
use App\Models\User;

class TenantApplicationPolicy
{
    /**
     * Owners bypass every check via Gate::before. Managers may review
     * applications linked to one of their assigned properties.
     * Property-less applications are owner-only.
     */
    public function view(User $user, TenantApplication $application): bool
    {
        if ($application->property_id === null) {
            return false;
        }

        return $user->properties->contains($application->property_id);
    }

    public function review(User $user, TenantApplication $application): bool
    {
        return $this->view($user, $application);
    }
}
