<?php


namespace App\Services;


use App\Repositories\Contracts\NotificationRepositoryInterface;


class NotificationService
{
    protected NotificationRepositoryInterface $repo;


    public function __construct(NotificationRepositoryInterface $repo)
    {
       $this->repo = $repo;
    }


    public function unreadCount(int $userId): int
    {
       return $this->repo->unreadCount($userId);
    }


    public function all(int $userId)
    {
       return $this->repo->all($userId);
    }


    public function unread(int $userId)
    {
       return $this->repo->unread($userId);
    }


    public function markAsRead(int $userId, string $notificationId)
    {
       return $this->repo->markAsRead($userId, $notificationId);
    }


    public function markAllAsRead(int $userId)
    {
       return $this->repo->markAllAsRead($userId);
    }
}