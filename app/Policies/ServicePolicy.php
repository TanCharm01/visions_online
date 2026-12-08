<?php

namespace App\Policies;

use App\Models\Service;
use App\Models\User;

/** A stylist edits only her own services. */
class ServicePolicy
{
    public function update(User $user, Service $service): bool
    {
        return $user->isStylist() && $user->stylist !== null && $service->stylist_id === $user->stylist->id;
    }

    public function delete(User $user, Service $service): bool
    {
        return $this->update($user, $service);
    }
}
