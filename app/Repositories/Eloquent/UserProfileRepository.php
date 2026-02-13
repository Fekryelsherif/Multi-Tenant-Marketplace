<?php

namespace App\Repositories\Eloquent;

use App\Models\User;
use App\Repositories\Contracts\UserProfileRepositoryInterface;
use Illuminate\Support\Facades\Hash;

class UserProfileRepository implements UserProfileRepositoryInterface
{
    public function getProfile(int $userId): array
    {
        $user = User::with('tenant')->findOrFail($userId);

        $profile = [
            'fname'  => $user->fname,
            'lname'  => $user->lname,
            'email'  => $user->email,
            'phone'  => $user->phone,
            'type'   => $user->type,
        ];

        if ($user->type !== 'super_admin') {
            $profile['tenant_name']   = $user->tenant->name ?? null;
            $profile['tenant_domain'] = $user->tenant->domain ?? null;
        }

        return $profile;
    }

    public function updateProfile(int $userId, array $data): array
    {
        $user = User::findOrFail($userId);

        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        unset($data['type'], $data['tenant_id']);

        $user->update($data);

        return $this->getProfile($userId);
    }

    public function deleteProfile(int $userId): void
    {
        User::findOrFail($userId)->delete();
    }
}