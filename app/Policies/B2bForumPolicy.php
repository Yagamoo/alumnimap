<?php

namespace App\Policies;

use App\Models\B2bForum;
use App\Models\User;

/** Membaca boleh untuk semua akun yang masuk. Admin hanya menghapus, lewat rute admin dengan alasan. */
class B2bForumPolicy
{
    public function create(User $user): bool
    {
        return $user->isAlumniTerverifikasi();
    }

    public function update(User $user, B2bForum $forum): bool
    {
        return $user->isAlumniTerverifikasi() && $forum->alumni_id === $user->alumniProfile->id;
    }

    public function ubahStatus(User $user, B2bForum $forum): bool
    {
        return $this->update($user, $forum);
    }

    public function delete(User $user, B2bForum $forum): bool
    {
        return $this->update($user, $forum);
    }
}
