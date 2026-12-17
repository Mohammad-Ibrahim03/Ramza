<?php

namespace App\Services;

use Illuminate\Auth\EloquentUserProvider;

final class VerifiedUserProvider extends EloquentUserProvider
{
    public function retrieveById($identifier)
    {
        $user = RoleIntegrity::verified(parent::retrieveById($identifier));
        if ($user && StaffMfa::staff($user) && ((StaffMfa::requiredForWeb($user) && !StaffMfa::active($user)) || !$user->is_active
            || !hash_equals(StaffMfa::proof($user), (string) session('staff_proof')))) {
            return null;
        }
        return $user;
    }

    public function retrieveByToken($identifier, #[\SensitiveParameter] $token)
    {
        $user = RoleIntegrity::verified(parent::retrieveByToken($identifier, $token));
        return $user && StaffMfa::staff($user) ? null : $user;
    }

    public function retrieveByCredentials(#[\SensitiveParameter] array $credentials)
    {
        return RoleIntegrity::verified(parent::retrieveByCredentials($credentials));
    }
}
