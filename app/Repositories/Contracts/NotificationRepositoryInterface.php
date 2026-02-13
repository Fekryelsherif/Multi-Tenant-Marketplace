<?php 

namespace App\Repositories\Contracts;


interface NotificationRepositoryInterface
{
    public function unreadCount(int $userId): int;
    public function all(int $userId);
    public function unread(int $userId);
    public function markAsRead(int $userId, string $notificationId);
    public function markAllAsRead(int $userId);
}