<?php

namespace App\Services;

use App\Repositories\Contracts\UserProfileRepositoryInterface;

class UserProfileService
{
    public function __construct(
        protected UserProfileRepositoryInterface $repo
    ) {}

    public function getProfile(int $userId): array
    {
        return $this->repo->getProfile($userId);
    }

    public function updateProfile(int $userId, array $data): array
    {
        return $this->repo->updateProfile($userId, $data);
    }

    public function deleteProfile(int $userId): void
    {
        $this->repo->deleteProfile($userId);
    }   
}