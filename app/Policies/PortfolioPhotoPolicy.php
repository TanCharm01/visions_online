<?php

namespace App\Policies;

use App\Models\PortfolioPhoto;
use App\Models\User;

/** A stylist removes only her own portfolio photos. */
class PortfolioPhotoPolicy
{
    public function delete(User $user, PortfolioPhoto $photo): bool
    {
        return $user->isStylist() && $user->stylist !== null && $photo->stylist_id === $user->stylist->id;
    }
}
