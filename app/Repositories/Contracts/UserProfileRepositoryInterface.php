<?php

namespace App\Repositories\Contracts;

interface UserProfileRepositoryInterface
{
    public function getProfile(int $userId): array;

    public function updateProfile(int $userId, array $data): array;

    public function deleteProfile(int $userId);
    
}