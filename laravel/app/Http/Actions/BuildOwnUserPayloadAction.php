<?php

namespace App\Http\Actions;

use App\Models\User;

/**
 * The authenticated user as the interface receives it: the profile plus the
 * use cases the API grants.
 *
 * Without the list the interface fell back to its own copy of the role
 * matrix, and where the copies diverged it hid actions the API accepts: the
 * syndic never saw "Iniciar análise" nor the assignment of an occurrence.
 * The interface already prefers this list when the session carries it.
 */
class BuildOwnUserPayloadAction
{
    /**
     * @return array<string, mixed>
     */
    public static function execute(User $user): array
    {
        return [...$user->toArray(), 'permissions' => $user->useCases()];
    }
}
