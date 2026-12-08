<?php

namespace App\Policies;

use App\Models\MediaWorkflow;
use App\Models\User;

class MediaWorkflowPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, MediaWorkflow $mediaWorkflow): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, MediaWorkflow $mediaWorkflow): bool
    {
        return $user->isAdmin();
    }
}
