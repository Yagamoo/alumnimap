<?php

namespace App\Policies;

use App\Models\Business;
use App\Models\User;

class BusinessPolicy
{
    /** Hanya alumni yang ijazahnya sudah disetujui boleh menambah usaha. */
    public function create(User $user): bool
    {
        return $user->isAlumniTerverifikasi();
    }

    public function update(User $user, Business $business): bool
    {
        return $this->milik($user, $business) && $business->status_verifikasi !== 'suspended';
    }

    public function delete(User $user, Business $business): bool
    {
        return $this->milik($user, $business);
    }

    public function view(User $user, Business $business): bool
    {
        return $this->milik($user, $business) || $user->isAdmin();
    }

    private function milik(User $user, Business $business): bool
    {
        return $user->role === 'alumni'
            && $user->alumniProfile
            && $business->alumni_id === $user->alumniProfile->id;
    }
}
