<?php

namespace App\Policies;

use App\Models\Business;
use App\Models\User;
use Illuminate\Auth\Access\Response;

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

    /** Saldo dan pencairan hanya untuk pemilik. Usaha yang disuspend tetap boleh melihatnya. */
    public function cairkan(User $user, Business $business): bool
    {
        return $this->milik($user, $business);
    }

    public function view(User $user, Business $business): bool
    {
        return $this->milik($user, $business) || $user->isAdmin();
    }

    /** Produk dan voucher hanya bisa dikelola pemilik, dan hanya saat usahanya terverifikasi. */
    public function kelolaKatalog(User $user, Business $business): Response
    {
        if (! $this->milik($user, $business)) {
            return Response::deny();
        }
        $alasan = $business->alasanKatalogTerkunci();

        return $alasan ? Response::deny($alasan) : Response::allow();
    }

    private function milik(User $user, Business $business): bool
    {
        return $user->role === 'alumni'
            && $user->alumniProfile
            && $business->alumni_id === $user->alumniProfile->id;
    }
}
